<?php

namespace App\Services;

use App\Enums\MedioPago;
use App\Models\Cuota;
use App\Models\Devolucion;
use App\Models\Pago;
use App\Models\User;
use App\Services\Pagos\PagoException;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Devoluciones (pago doble de padres separados, retiro del alumno…).
 * Se asocian a un pago confirmado de la cuota y restan del total pagado.
 */
class DevolucionService
{
    public function __construct(
        private CuotaService $cuotas,
        private AuditoriaService $auditoria,
    ) {}

    public function registrar(
        Cuota $cuota,
        Pago $pagoOrigen,
        int $monto,
        MedioPago $medio,
        CarbonInterface $fecha,
        string $motivo,
        User $usuario,
    ): Devolucion {
        if ($monto <= 0) {
            throw new PagoException('El monto debe ser mayor que cero.');
        }

        if (trim($motivo) === '') {
            throw new PagoException('La devolución requiere un motivo.');
        }

        return DB::transaction(function () use ($cuota, $pagoOrigen, $monto, $medio, $fecha, $motivo, $usuario) {
            $cuota = Cuota::query()->lockForUpdate()->findOrFail($cuota->id);
            $pago = Pago::query()->lockForUpdate()->findOrFail($pagoOrigen->id);

            if ($pago->cuota_id !== $cuota->id || ! $pago->cuenta()) {
                throw new PagoException('La devolución debe asociarse a un pago confirmado y vigente de esta cuota.');
            }

            $devueltoDelPago = (int) $pago->devoluciones()->sum('monto');
            if ($monto > $pago->monto - $devueltoDelPago) {
                throw new PagoException('El monto supera lo que queda por devolver de ese pago.');
            }

            if ($monto > $this->cuotas->totalPagado($cuota)) {
                throw new PagoException('El monto supera el total pagado de la cuota.');
            }

            $devolucion = Devolucion::create([
                'cuota_id' => $cuota->id,
                'pago_id' => $pago->id,
                'monto' => $monto,
                'medio' => $medio,
                'fecha' => $fecha,
                'autorizado_por' => $usuario->id,
                'motivo' => mb_substr(trim($motivo), 0, 500),
            ]);

            $this->cuotas->recalcular($cuota);

            return $devolucion;
        });
    }
}
