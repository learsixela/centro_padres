<?php

namespace App\Services;

use App\Models\GrupoFamiliar;
use App\Models\Pago;
use Barryvdh\DomPDF\Facade\Pdf;
use InvalidArgumentException;

/**
 * Recibo interno en PDF (no es boleta SII, §3), de cuota o de pedido de
 * libros. Sin RUT ni teléfono.
 */
class ReciboPdfService
{
    public function __construct(
        private CuotaService $cuotas,
        private PedidoLibrosService $pedidos,
    ) {}

    public function generar(Pago $pago): string
    {
        if (! $pago->cuenta()) {
            throw new InvalidArgumentException('Solo hay recibo para pagos confirmados y vigentes.');
        }

        $pago->loadMissing(['cuota.anioEscolar', 'pedido', 'confirmadoPor:id,name']);

        return Pdf::loadView('pdf.recibo', [
            'pago' => $pago,
            'grupo' => GrupoFamiliar::withTrashed()->find($pago->grupoFamiliarId()),
            'resumen' => $this->resumen($pago),
            'de' => $pago->esDeLibros() ? 'del pedido' : 'de la cuota',
            'emitido' => now(),
        ])->setPaper('a5')->output();
    }

    /** Estado del destino del pago (cuota o pedido). */
    public function resumen(Pago $pago): array
    {
        return $pago->esDeLibros()
            ? $this->pedidos->resumen($pago->pedido)
            : $this->cuotas->resumen($pago->cuota);
    }

    public function nombreArchivo(Pago $pago): string
    {
        return 'recibo-'.$pago->numeroRecibo().'.pdf';
    }
}
