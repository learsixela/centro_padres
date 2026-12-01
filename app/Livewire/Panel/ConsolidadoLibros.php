<?php

namespace App\Livewire\Panel;

use App\Exports\ConsolidadoLibrosExport;
use App\Models\AnioEscolar;
use App\Models\PedidoLibros;
use App\Services\AuditoriaService;
use App\Services\ConsolidadoLibrosService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Reporte: pedidos de libros consolidados por nivel/curso y asignatura (§10). */
#[Layout('layouts.app')]
#[Title('Consolidado de libros')]
class ConsolidadoLibros extends Component
{
    public function mount(): void
    {
        Gate::authorize('viewAny', PedidoLibros::class);
    }

    /** Cada exportación queda auditada (§10). */
    public function exportar(ConsolidadoLibrosService $consolidado, AuditoriaService $auditoria): BinaryFileResponse
    {
        $this->authorize('viewAny', PedidoLibros::class);
        $anio = AnioEscolar::activo() ?? abort(409, 'No hay año activo.');
        $filas = $consolidado->filas($anio);

        $auditoria->registrar('exportar', 'consolidado_libros', ['anio' => $anio->anio, 'filas' => count($filas)]);

        return Excel::download(new ConsolidadoLibrosExport($filas), "consolidado-libros-{$anio->anio}.xlsx");
    }

    public function render(ConsolidadoLibrosService $consolidado)
    {
        $anio = AnioEscolar::activo();

        return view('livewire.panel.consolidado-libros', [
            'anio' => $anio,
            'filas' => $anio ? $consolidado->filas($anio) : [],
        ]);
    }
}
