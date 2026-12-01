<?php

namespace App\Livewire\Panel;

use App\Exports\ReporteExport;
use App\Models\AnioEscolar;
use App\Models\Nivel;
use App\Services\AuditoriaService;
use App\Services\ReportesService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Reportes (§10): recaudación por nivel/curso, morosos y devoluciones.
 * Ver el listado de morosos y cada exportación quedan auditados (§12).
 * Exportar morosos (con nombres y correos) es solo del administrador.
 */
#[Layout('layouts.app')]
#[Title('Reportes')]
class Reportes extends Component
{
    private const TIPOS = ['recaudacion', 'morosos', 'devoluciones'];

    #[Url]
    public string $tipo = 'recaudacion';

    #[Url]
    public ?int $nivelId = null;

    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    public function mount(AuditoriaService $auditoria): void
    {
        Gate::authorize('acceder-panel');

        $this->tipo = in_array($this->tipo, self::TIPOS, true) ? $this->tipo : 'recaudacion';
        $this->desde = $this->desde ?: now()->startOfYear()->toDateString();
        $this->hasta = $this->hasta ?: now()->toDateString();
        $this->auditarListado($auditoria);
    }

    public function updatedTipo(AuditoriaService $auditoria): void
    {
        abort_unless(in_array($this->tipo, self::TIPOS, true), 400);
        $this->auditarListado($auditoria);
    }

    public function updatedNivelId(AuditoriaService $auditoria): void
    {
        $this->auditarListado($auditoria);
    }

    /** §12: las vistas de listados completos con datos personales se auditan. */
    private function auditarListado(AuditoriaService $auditoria): void
    {
        if ($this->tipo === 'morosos') {
            $auditoria->registrar('ver_listado', 'morosos', ['nivel_id' => $this->nivelId]);
        }
    }

    public function exportar(ReportesService $reportes, AuditoriaService $auditoria): BinaryFileResponse
    {
        Gate::authorize('acceder-panel');

        if ($this->tipo === 'morosos') {
            Gate::authorize('administrar');
        }

        $anio = AnioEscolar::activo() ?? abort(409, 'No hay año activo.');
        [$encabezados, $filas] = $this->datos($reportes, $anio);

        $auditoria->registrar('exportar', 'reporte_'.$this->tipo, ['anio' => $anio->anio, 'filas' => count($filas)]
            + ($this->tipo === 'devoluciones' ? ['desde' => $this->desde, 'hasta' => $this->hasta] : [])
            + ($this->tipo === 'morosos' ? ['nivel_id' => $this->nivelId] : []));

        $nombre = $this->tipo === 'devoluciones' ? "devoluciones-{$this->desde}-{$this->hasta}.xlsx" : "{$this->tipo}-{$anio->anio}.xlsx";

        return Excel::download(new ReporteExport($encabezados, $filas), $nombre);
    }

    /** @return array{0: list<string>, 1: list<array<string, mixed>>} */
    private function datos(ReportesService $reportes, AnioEscolar $anio): array
    {
        return match ($this->tipo) {
            'morosos' => [
                ['Grupo', 'Estado', 'Saldo', 'Apoderados', 'Correos', 'Niveles y cursos'],
                $reportes->morosos($anio, $this->nivelId),
            ],
            'devoluciones' => [
                ['Fecha', 'Grupo', 'Monto', 'Medio', 'Motivo', 'Autorizada por'],
                $reportes->devoluciones($this->fecha($this->desde), $this->fecha($this->hasta)),
            ],
            default => [
                ['Nivel', 'Curso', 'Alumnos', 'Al día (pagada o exenta)', 'Pago parcial', 'Pendiente'],
                $reportes->recaudacion($anio),
            ],
        };
    }

    private function fecha(string $valor): Carbon
    {
        try {
            return Carbon::parse($valor);
        } catch (\Throwable) {
            return now();
        }
    }

    public function render(ReportesService $reportes)
    {
        $anio = AnioEscolar::activo();
        [$encabezados, $filas] = $anio ? $this->datos($reportes, $anio) : [[], []];

        return view('livewire.panel.reportes', [
            'anio' => $anio,
            'encabezados' => $encabezados,
            'filas' => $filas,
            'totales' => $anio && $this->tipo === 'recaudacion' ? $reportes->totalesRecaudacion($anio) : null,
            'niveles' => Nivel::query()->orderBy('orden')->get(),
        ]);
    }
}
