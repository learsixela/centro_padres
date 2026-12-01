<?php

namespace App\Services;

use App\Models\Cuota;
use App\Models\Devolucion;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\Pago;
use App\Models\PedidoLibros;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Regla 9: unir grupos familiares (padres separados). Los hijos (y con
 * ellos sus vínculos) pasan del grupo origen al destino; el origen queda
 * soft-deleted. Todo en una transacción y auditado.
 *
 * Los pagos de la cuota del origen se reasignan a la cuota del destino y se
 * informa el exceso pagado, que debe registrarse como devolución.
 */
class UnionGrupoService
{
    public function __construct(
        private AuditoriaService $auditoria,
        private CuotaService $cuotas,
    ) {}

    /**
     * @return array{hijos_movidos: int, cuotas_movidas: int, cuotas_fusionadas: int, pedidos_movidos: int, exceso: int}
     */
    public function unir(GrupoFamiliar $destino, GrupoFamiliar $origen, string $motivo): array
    {
        if ($destino->is($origen)) {
            throw new InvalidArgumentException('El grupo de origen y el de destino deben ser distintos.');
        }

        if ($destino->trashed() || $origen->trashed()) {
            throw new InvalidArgumentException('No se puede unir un grupo eliminado.');
        }

        if (trim($motivo) === '') {
            throw new InvalidArgumentException('La unión requiere un motivo.');
        }

        return DB::transaction(function () use ($destino, $origen, $motivo) {
            // Bloqueo para evitar uniones concurrentes sobre los mismos grupos.
            GrupoFamiliar::query()->whereKey([$destino->id, $origen->id])->lockForUpdate()->get();

            $hijos = Hijo::query()->where('grupo_familiar_id', $origen->id)->get();
            foreach ($hijos as $hijo) {
                $hijo->update(['grupo_familiar_id' => $destino->id]);
            }

            $movidas = 0;
            $fusionadas = 0;
            $exceso = 0;

            foreach (Cuota::query()->where('grupo_familiar_id', $origen->id)->get() as $cuotaOrigen) {
                $cuotaDestino = Cuota::query()
                    ->where('grupo_familiar_id', $destino->id)
                    ->where('anio_escolar_id', $cuotaOrigen->anio_escolar_id)
                    ->first();

                if ($cuotaDestino === null) {
                    // El destino no tenía cuota ese año: la del origen pasa tal cual.
                    $cuotaOrigen->update(['grupo_familiar_id' => $destino->id]);
                    $movidas++;

                    continue;
                }

                // Una sola cuota por grupo y año: la del origen queda con el grupo eliminado.
                $exceso += $this->reasignarPagos($cuotaOrigen, $cuotaDestino);
                $fusionadas++;
            }

            // Los pedidos de libros (y sus pagos) siguen a los hijos.
            $pedidos = PedidoLibros::withTrashed()->where('grupo_familiar_id', $origen->id)->get();
            foreach ($pedidos as $pedido) {
                $pedido->update(['grupo_familiar_id' => $destino->id]);
            }

            $notas = trim(($destino->notas ?? '')."\nUnido con {$origen->codigo} el ".now()->format('d-m-Y').'.');
            $destino->update(['notas' => $notas]);

            $origen->eliminarConMotivo("Unido a {$destino->codigo}: {$motivo}");

            $resultado = [
                'hijos_movidos' => $hijos->count(),
                'cuotas_movidas' => $movidas,
                'cuotas_fusionadas' => $fusionadas,
                'pedidos_movidos' => $pedidos->count(),
                'exceso' => $exceso,
            ];

            $this->auditoria->registrar('unir_grupos', $destino, $resultado + [
                'grupo_origen_id' => $origen->id,
                'grupo_origen_codigo' => $origen->codigo,
                'motivo' => $motivo,
            ]);

            return $resultado;
        });
    }

    /**
     * Mueve los pagos (y sus devoluciones) de la cuota del origen a la del
     * destino, recalcula ambas y devuelve el exceso pagado por sobre el monto,
     * que el personal debe registrar como devolución.
     */
    protected function reasignarPagos(Cuota $origen, Cuota $destino): int
    {
        Cuota::query()->whereKey([$origen->id, $destino->id])->lockForUpdate()->get();

        Pago::query()->where('cuota_id', $origen->id)->get()
            ->each(fn (Pago $pago) => $pago->update(['cuota_id' => $destino->id]));

        Devolucion::query()->where('cuota_id', $origen->id)->get()
            ->each(fn (Devolucion $devolucion) => $devolucion->update(['cuota_id' => $destino->id]));

        $this->cuotas->recalcular($origen);
        $this->cuotas->recalcular($destino);

        return $this->cuotas->exceso($destino);
    }
}
