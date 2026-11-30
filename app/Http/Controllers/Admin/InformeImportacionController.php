<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\Importacion;
use App\Services\AuditoriaService;
use App\Services\Importacion\InformeImportacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Descarga del informe de la última importación del administrador (CSV).
 * Solo totales y códigos de grupo. Queda auditada.
 */
class InformeImportacionController extends Controller
{
    public function __invoke(Request $request, AuditoriaService $auditoria): Response
    {
        Gate::authorize('administrar');

        $informe = Cache::get(Importacion::CACHE_INFORME.$request->user()->id);

        abort_if($informe === null, 404, 'No hay un informe reciente. Vuelve a ejecutar la importación.');

        $auditoria->registrar('exportar', 'InformeImportacion', ['simulacion' => $informe['simulacion']]);

        $nombre = 'informe-importacion-'.$informe['anio_destino'].'-'.now()->format('Ymd-His').'.csv';

        return response(InformeImportacion::aCsv($informe), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$nombre.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
