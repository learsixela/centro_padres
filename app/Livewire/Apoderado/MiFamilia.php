<?php

namespace App\Livewire\Apoderado;

use App\Models\AnioEscolar;
use App\Models\GrupoFamiliar;
use App\Models\Nivel;
use App\Services\RegistroApoderadoService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Mi familia": hijos con nivel/curso, apoderados vinculados y estado de la
 * cuota. Solo los grupos donde el apoderado tiene vínculos vigentes.
 */
#[Layout('layouts.app')]
#[Title('Mi familia')]
class MiFamilia extends Component
{
    public ?int $grupoNuevoHijo = null;

    public string $nombreHijo = '';

    public string $nivelHijo = '';

    public function agregarHijo(RegistroApoderadoService $registro): void
    {
        $apoderado = auth()->user()->apoderado ?? abort(403);
        $grupo = GrupoFamiliar::findOrFail($this->grupoNuevoHijo);
        $this->authorize('agregarHijo', $grupo);

        $this->validate([
            'nombreHijo' => ['required', 'string', 'max:150'],
            'nivelHijo' => ['nullable', 'integer', 'exists:niveles,id'],
        ], [], ['nombreHijo' => 'nombre', 'nivelHijo' => 'nivel']);

        $registro->crearHijo($grupo, [$apoderado], trim($this->nombreHijo), $this->nivelHijo !== '' ? (int) $this->nivelHijo : null);

        $this->reset('nombreHijo', 'nivelHijo', 'grupoNuevoHijo');
        session()->flash('status', 'Hijo agregado. El Centro de Padres completará el nivel y curso si faltan.');
    }

    public function render()
    {
        $apoderado = auth()->user()->apoderado;
        $anio = AnioEscolar::activo();

        $grupos = $apoderado
            ? GrupoFamiliar::query()
                ->whereIn('id', $apoderado->gruposIds())
                ->with([
                    'hijos' => fn ($q) => $q->orderBy('nombre'),
                    'hijos.nivel',
                    'hijos.curso',
                    'cuotas' => fn ($q) => $q->where('anio_escolar_id', $anio?->id),
                ])
                ->get()
            : collect();

        $coApoderados = [];
        foreach ($grupos as $grupo) {
            $coApoderados[$grupo->id] = $grupo->apoderadosVigentes()->orderBy('nombre')->pluck('nombre');
        }

        return view('livewire.apoderado.mi-familia', [
            'apoderado' => $apoderado,
            'grupos' => $grupos,
            'coApoderados' => $coApoderados,
            'anio' => $anio,
            'niveles' => Nivel::query()->orderBy('orden')->get(['id', 'nombre']),
        ]);
    }
}
