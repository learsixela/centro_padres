<?php

namespace App\Services;

use App\Enums\EstadoApoderado;
use App\Models\Apoderado;
use App\Models\GrupoFamiliar;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Anonimización (§12): retención anual y derecho de supresión. Nombre →
 * "Anonimizado"; correo, teléfono y documento → null. Los montos (cuotas,
 * pagos, devoluciones, pedidos) se conservan para la contabilidad.
 *
 * Usa consultas directas (sin eventos de modelo) para no copiar valores
 * antiguos en la auditoría: se registra una sola entrada por grupo o
 * apoderado, sin datos personales.
 */
class AnonimizacionService
{
    public const TEXTO = 'Anonimizado';

    public function __construct(
        private AuditoriaService $auditoria,
        private Parametros $parametros,
    ) {}

    /**
     * Plan de retención: grupos (incluidos los eliminados) sin actividad
     * desde hace más de `retencion_anios`, y los apoderados que solo
     * pertenecen a esos grupos (o a grupos ya anonimizados).
     *
     * @return array{grupos: Collection<int, int>, apoderados: Collection<int, int>, hijos: int, corte: CarbonInterface}
     */
    public function planRetencion(): array
    {
        $corte = now()->subYears(max(1, $this->parametros->entero('retencion_anios')));
        $minimo = "'1000-01-01'";

        $grupos = DB::table('grupos_familiares as g')
            ->whereNull('g.anonimizado_at')
            ->whereRaw("GREATEST(
                g.created_at,
                COALESCE(g.deleted_at, {$minimo}),
                COALESCE((SELECT MAX(c.created_at) FROM cuotas c WHERE c.grupo_familiar_id = g.id), {$minimo}),
                COALESCE((SELECT MAX(p.fecha_pago) FROM pagos p JOIN cuotas c ON c.id = p.cuota_id WHERE c.grupo_familiar_id = g.id), {$minimo}),
                COALESCE((SELECT MAX(d.fecha) FROM devoluciones d JOIN cuotas c ON c.id = d.cuota_id WHERE c.grupo_familiar_id = g.id), {$minimo}),
                COALESCE((SELECT MAX(pl.created_at) FROM pedidos_libros pl WHERE pl.grupo_familiar_id = g.id), {$minimo}),
                COALESCE((SELECT MAX(p.fecha_pago) FROM pagos p JOIN pedidos_libros pl ON pl.id = p.pedido_libros_id WHERE pl.grupo_familiar_id = g.id), {$minimo})
            ) < ?", [$corte])
            ->pluck('g.id');

        $apoderados = $this->apoderadosDe($grupos)
            ->filter(fn (int $id) => $this->gruposDelApoderado($id)->every(fn (int $g) => $grupos->contains($g) || $this->grupoAnonimizado($g)))
            ->values();

        return [
            'grupos' => $grupos,
            'apoderados' => $apoderados,
            'hijos' => DB::table('hijos')->whereIn('grupo_familiar_id', $grupos)->count(),
            'corte' => $corte,
        ];
    }

    /** Ejecuta la retención. Devuelve los totales (sin datos personales). */
    public function aplicarRetencion(): array
    {
        $plan = $this->planRetencion();

        foreach ($plan['grupos'] as $grupoId) {
            DB::transaction(function () use ($grupoId, $plan) {
                $hijos = $this->anonimizarHijos($grupoId);
                $apoderados = $this->apoderadosDe(collect([$grupoId]))->intersect($plan['apoderados']);
                $apoderados->each(fn (int $id) => $this->anonimizarFilaApoderado($id));

                DB::table('grupos_familiares')->where('id', $grupoId)->update([
                    'notas' => null, 'motivo_revision' => null, 'anonimizado_at' => now(), 'updated_at' => now(),
                ]);

                $this->auditoria->registrar('anonimizar', 'GrupoFamiliar', [
                    'motivo' => 'retención',
                    'hijos' => $hijos,
                    'apoderados' => $apoderados->count(),
                ], $grupoId);
            });
        }

        return ['grupos' => $plan['grupos']->count(), 'apoderados' => $plan['apoderados']->count(), 'hijos' => $plan['hijos']];
    }

    /**
     * Derecho de supresión de un apoderado. Sus hijos se anonimizan solo
     * si en el grupo no queda otro apoderado con datos (el otro padre).
     */
    public function suprimirApoderado(Apoderado $apoderado): void
    {
        DB::transaction(function () use ($apoderado) {
            $this->anonimizarFilaApoderado($apoderado->id);

            foreach ($this->gruposDelApoderado($apoderado->id) as $grupoId) {
                $quedanOtros = $this->apoderadosDe(collect([$grupoId]))
                    ->reject(fn (int $id) => $id === $apoderado->id)
                    ->contains(fn (int $id) => DB::table('apoderados')->where('id', $id)->whereNull('anonimizado_at')->exists());

                if (! $quedanOtros) {
                    $this->anonimizarHijos($grupoId);
                    DB::table('grupos_familiares')->where('id', $grupoId)->update(['notas' => null, 'anonimizado_at' => now(), 'updated_at' => now()]);
                }
            }

            $this->auditoria->registrar('anonimizar', 'Apoderado', ['motivo' => 'derecho de supresión'], $apoderado->id);
        });
    }

    private function anonimizarFilaApoderado(int $id): void
    {
        DB::table('apoderados')->where('id', $id)->update([
            'nombre' => self::TEXTO,
            'email' => null,
            'telefono_cifrado' => null,
            'documento_cifrado' => null,
            'documento_hash' => null,
            'estado' => EstadoApoderado::Inactivo->value,
            'anonimizado_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('consentimientos')->where('apoderado_id', $id)->update(['ip' => null, 'user_agent' => null]);

        DB::table('solicitudes_correccion')->where('apoderado_id', $id)->update([
            'solicitante_nombre' => self::TEXTO,
            'solicitante_email' => '',
            'datos_propuestos' => null,
            'motivo' => self::TEXTO,
        ]);

        DB::table('solicitudes_derechos')->where('apoderado_id', $id)->update(['detalle' => null]);
    }

    private function anonimizarHijos(int $grupoId): int
    {
        return DB::table('hijos')->where('grupo_familiar_id', $grupoId)->update(['nombre' => self::TEXTO, 'updated_at' => now()]);
    }

    /** Apoderados con algún vínculo (vigente o cerrado) a hijos de estos grupos. */
    private function apoderadosDe(Collection $grupoIds): Collection
    {
        return DB::table('apoderado_hijo as ah')
            ->join('hijos as h', 'h.id', '=', 'ah.hijo_id')
            ->whereIn('h.grupo_familiar_id', $grupoIds)
            ->distinct()
            ->pluck('ah.apoderado_id')
            ->map(fn ($id) => (int) $id);
    }

    private function gruposDelApoderado(int $apoderadoId): Collection
    {
        return DB::table('apoderado_hijo as ah')
            ->join('hijos as h', 'h.id', '=', 'ah.hijo_id')
            ->where('ah.apoderado_id', $apoderadoId)
            ->distinct()
            ->pluck('h.grupo_familiar_id')
            ->map(fn ($id) => (int) $id);
    }

    private function grupoAnonimizado(int $grupoId): bool
    {
        return GrupoFamiliar::withTrashed()->whereKey($grupoId)->whereNotNull('anonimizado_at')->exists();
    }
}
