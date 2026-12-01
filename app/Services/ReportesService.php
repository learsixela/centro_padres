<?php

namespace App\Services;

use App\Enums\EstadoCuota;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\Devolucion;
use App\Models\Pago;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Reportes (§10): recaudación por nivel/curso, morosos y devoluciones.
 * Solo los datos necesarios: nunca RUT ni teléfono.
 */
class ReportesService
{
    public function __construct(private CuotaService $cuotas) {}

    /**
     * Alumnos por nivel/curso según el estado de la cuota de su grupo. La
     * cuota es del grupo (no del alumno), así que se cuentan alumnos, no
     * pesos: sumar montos por curso contaría dos veces a los hermanos.
     *
     * @return list<array{nivel: string, curso: string, alumnos: int, al_dia: int, parcial: int, pendiente: int}>
     */
    public function recaudacion(AnioEscolar $anio): array
    {
        $alDia = [EstadoCuota::Pagada->value, EstadoCuota::Exenta->value];

        return DB::table('hijos as h')
            ->join('grupos_familiares as g', 'g.id', '=', 'h.grupo_familiar_id')
            ->join('cuotas as c', fn ($j) => $j->on('c.grupo_familiar_id', '=', 'g.id')->where('c.anio_escolar_id', $anio->id))
            ->leftJoin('niveles as n', 'n.id', '=', 'h.nivel_id')
            ->leftJoin('cursos as cu', 'cu.id', '=', 'h.curso_id')
            ->whereNull('h.deleted_at')
            ->whereNull('g.deleted_at')
            ->groupBy('n.orden', 'n.nombre', 'cu.nombre')
            ->orderByRaw('n.orden IS NULL, n.orden')->orderBy('cu.nombre')
            ->selectRaw('n.nombre as nivel, cu.nombre as curso, COUNT(*) as alumnos')
            ->selectRaw('SUM(c.estado IN (?, ?)) as al_dia', $alDia)
            ->selectRaw('SUM(c.estado = ?) as parcial', [EstadoCuota::Parcial->value])
            ->selectRaw('SUM(c.estado = ?) as pendiente', [EstadoCuota::Pendiente->value])
            ->get()
            ->map(fn ($f) => [
                'nivel' => $f->nivel ?? 'Nivel pendiente',
                'curso' => $f->curso ?? 'Curso pendiente',
                'alumnos' => (int) $f->alumnos,
                'al_dia' => (int) $f->al_dia,
                'parcial' => (int) $f->parcial,
                'pendiente' => (int) $f->pendiente,
            ])
            ->all();
    }

    /** Totales del año: recaudado neto de cuotas, de libros y grupos al día. */
    public function totalesRecaudacion(AnioEscolar $anio): array
    {
        $cuotas = Cuota::query()->where('anio_escolar_id', $anio->id)->whereHas('grupoFamiliar');
        $cuotaIds = (clone $cuotas)->pluck('id');

        $pagosCuotas = (int) Pago::query()->whereIn('cuota_id', $cuotaIds)->vigentes()->sum('monto');
        $devoluciones = (int) Devolucion::query()->whereIn('cuota_id', $cuotaIds)->sum('monto');
        $libros = (int) Pago::query()->vigentes()
            ->whereHas('pedido', fn ($q) => $q->where('anio_escolar_id', $anio->id))
            ->sum('monto');

        return [
            'cuotas' => $pagosCuotas - $devoluciones,
            'devoluciones' => $devoluciones,
            'libros' => $libros,
            'grupos' => (clone $cuotas)->count(),
            'grupos_al_dia' => (clone $cuotas)->whereIn('estado', [EstadoCuota::Pagada, EstadoCuota::Exenta])->count(),
        ];
    }

    /**
     * Grupos con la cuota pendiente o parcial. Para cobrar: código, estado,
     * saldo, apoderados vigentes con su correo y los niveles/cursos de los
     * hijos (sin nombres de alumnos, RUT ni teléfono).
     *
     * @return list<array{grupo: string, estado: string, saldo: int, apoderados: string, correos: string, cursos: string}>
     */
    public function morosos(AnioEscolar $anio, ?int $nivelId = null): array
    {
        return Cuota::query()
            ->where('anio_escolar_id', $anio->id)
            ->whereIn('estado', [EstadoCuota::Pendiente, EstadoCuota::Parcial])
            ->whereHas('grupoFamiliar', fn ($q) => $q->when($nivelId, fn ($q) => $q->whereHas('hijos', fn ($h) => $h->where('nivel_id', $nivelId))))
            ->with(['grupoFamiliar.hijos.nivel', 'grupoFamiliar.hijos.curso'])
            ->get()
            ->sortBy(fn (Cuota $c) => $c->grupoFamiliar->codigo)
            ->map(function (Cuota $c) {
                $apoderados = $c->grupoFamiliar->apoderadosVigentes()->orderBy('nombre')->get(['nombre', 'email']);

                return [
                    'grupo' => $c->grupoFamiliar->codigo,
                    'estado' => $c->estado->etiqueta(),
                    'saldo' => $this->cuotas->saldo($c),
                    'apoderados' => $apoderados->pluck('nombre')->join(', '),
                    'correos' => $apoderados->pluck('email')->filter()->unique()->join(', '),
                    'cursos' => $c->grupoFamiliar->hijos
                        ->map(fn ($h) => ($h->nivel?->nombre ?? 'Nivel pendiente').($h->curso ? ' '.$h->curso->nombre : ''))
                        ->join(', '),
                ];
            })
            ->values()
            ->all();
    }

    /** @return list<array{fecha: string, grupo: string, monto: int, medio: string, motivo: string, autorizado_por: string}> */
    public function devoluciones(CarbonInterface $desde, CarbonInterface $hasta): array
    {
        return Devolucion::query()
            ->whereBetween('fecha', [$desde->copy()->startOfDay(), $hasta->copy()->endOfDay()])
            ->with(['cuota.grupoFamiliar' => fn ($q) => $q->withTrashed(), 'autorizadoPor:id,name'])
            ->orderBy('fecha')
            ->get()
            ->map(fn (Devolucion $d) => [
                'fecha' => $d->fecha->format('d-m-Y'),
                'grupo' => $d->cuota->grupoFamiliar?->codigo ?? '',
                'monto' => $d->monto,
                'medio' => $d->medio->etiqueta(),
                'motivo' => $d->motivo,
                'autorizado_por' => $d->autorizadoPor?->name ?? '',
            ])
            ->all();
    }
}
