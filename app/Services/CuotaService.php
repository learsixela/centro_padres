<?php

namespace App\Services;

use App\Enums\EstadoCuota;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\Devolucion;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cuota anual del grupo familiar (§6.2):
 * total pagado = Σ pagos confirmados no anulados − Σ devoluciones.
 * pagada si total ≥ monto; parcial si 0 < total < monto; pendiente si 0.
 * `exenta` no se recalcula.
 */
class CuotaService
{
    public function __construct(private AuditoriaService $auditoria) {}

    /**
     * Regla 1: al crear un grupo para un año se crea su cuota con el monto
     * del año. Idempotente: nunca crea una segunda cuota (índice único).
     */
    public function crearParaGrupo(GrupoFamiliar $grupo, AnioEscolar $anio): Cuota
    {
        return Cuota::query()->firstOrCreate(
            ['grupo_familiar_id' => $grupo->id, 'anio_escolar_id' => $anio->id],
            ['monto' => $anio->monto_cuota, 'estado' => EstadoCuota::Pendiente],
        );
    }

    public function totalPagado(Cuota $cuota): int
    {
        $pagos = (int) Pago::query()->where('cuota_id', $cuota->id)->vigentes()->sum('monto');
        $devoluciones = (int) Devolucion::query()->where('cuota_id', $cuota->id)->sum('monto');

        return $pagos - $devoluciones;
    }

    /** Lo que falta para completar la cuota (nunca negativo). */
    public function saldo(Cuota $cuota): int
    {
        return max(0, $cuota->monto - $this->totalPagado($cuota));
    }

    /** Lo pagado por sobre el monto (p. ej. tras unir grupos): debe devolverse. */
    public function exceso(Cuota $cuota): int
    {
        return max(0, $this->totalPagado($cuota) - $cuota->monto);
    }

    /**
     * Recalcula el estado. Debe llamarse en la misma transacción en que se
     * confirma, rechaza o anula un pago, o se registra una devolución.
     */
    public function recalcular(Cuota $cuota): Cuota
    {
        $cuota->refresh();

        if ($cuota->estado === EstadoCuota::Exenta) {
            return $cuota;
        }

        $total = $this->totalPagado($cuota);

        $estado = match (true) {
            $total >= $cuota->monto => EstadoCuota::Pagada,
            $total > 0 => EstadoCuota::Parcial,
            default => EstadoCuota::Pendiente,
        };

        if ($cuota->estado !== $estado) {
            $cuota->update(['estado' => $estado]);
        }

        return $cuota;
    }

    /** Solo un administrador, con motivo (§3). */
    public function marcarExenta(Cuota $cuota, string $motivo): void
    {
        if (trim($motivo) === '') {
            throw new InvalidArgumentException('La exención requiere un motivo.');
        }

        DB::transaction(function () use ($cuota, $motivo) {
            $cuota->update(['estado' => EstadoCuota::Exenta, 'motivo_exencion' => mb_substr(trim($motivo), 0, 500)]);
            $this->auditoria->registrar('exentar_cuota', $cuota, ['motivo' => $motivo]);
        });
    }

    public function quitarExencion(Cuota $cuota): void
    {
        DB::transaction(function () use ($cuota) {
            $cuota->update(['estado' => EstadoCuota::Pendiente, 'motivo_exencion' => null]);
            $this->recalcular($cuota);
        });
    }

    /** Resumen para pantallas y correos (sin datos personales). */
    public function resumen(Cuota $cuota): array
    {
        $total = $this->totalPagado($cuota);

        return [
            'monto' => $cuota->monto,
            'pagado' => $total,
            'saldo' => max(0, $cuota->monto - $total),
            'exceso' => max(0, $total - $cuota->monto),
            'estado' => $cuota->estado,
        ];
    }
}
