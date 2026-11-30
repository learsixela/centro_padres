<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Services\ReciboPdfService;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/** Descarga del recibo PDF de un pago (solo personal). */
class ReciboController extends Controller
{
    public function __invoke(Pago $pago, ReciboPdfService $recibos): Response
    {
        Gate::authorize('view', $pago);
        abort_unless($pago->cuenta(), 404, 'Solo hay recibo para pagos confirmados y vigentes.');

        return response($recibos->generar($pago), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$recibos->nombreArchivo($pago).'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
