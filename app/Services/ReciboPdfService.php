<?php

namespace App\Services;

use App\Models\Pago;
use Barryvdh\DomPDF\Facade\Pdf;
use InvalidArgumentException;

/**
 * Recibo interno en PDF (no es boleta SII, §3). Sin RUT ni teléfono.
 */
class ReciboPdfService
{
    public function __construct(private CuotaService $cuotas) {}

    public function generar(Pago $pago): string
    {
        if (! $pago->cuenta()) {
            throw new InvalidArgumentException('Solo hay recibo para pagos confirmados y vigentes.');
        }

        $pago->loadMissing(['cuota.anioEscolar', 'cuota.grupoFamiliar' => fn ($q) => $q->withTrashed(), 'confirmadoPor:id,name']);
        $cuota = $pago->cuota;

        return Pdf::loadView('pdf.recibo', [
            'pago' => $pago,
            'cuota' => $cuota,
            'grupo' => $cuota->grupoFamiliar,
            'resumen' => $this->cuotas->resumen($cuota),
            'emitido' => now(),
        ])->setPaper('a5')->output();
    }

    public function nombreArchivo(Pago $pago): string
    {
        return 'recibo-'.$pago->numeroRecibo().'.pdf';
    }
}
