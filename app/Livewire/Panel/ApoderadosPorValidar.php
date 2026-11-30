<?php

namespace App\Livewire\Panel;

use App\Enums\EstadoApoderado;
use App\Models\Apoderado;
use App\Services\RegistroApoderadoService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Bandeja de apoderados autorregistrados pendientes de validación (regla 11). */
#[Layout('layouts.app')]
#[Title('Apoderados por validar')]
class ApoderadosPorValidar extends Component
{
    use WithPagination;

    public function mount(): void
    {
        Gate::authorize('viewAny', Apoderado::class);
    }

    public function validar(int $id, RegistroApoderadoService $registro): void
    {
        $apoderado = Apoderado::query()->where('estado', EstadoApoderado::PendienteValidacion)->findOrFail($id);
        $this->authorize('validar', $apoderado);

        $registro->validar($apoderado);
        session()->flash('status', 'Apoderado validado.');
    }

    public function render()
    {
        $pendientes = Apoderado::query()
            ->where('estado', EstadoApoderado::PendienteValidacion)
            ->orderBy('created_at')
            ->paginate(25);

        $grupos = [];
        foreach ($pendientes as $apoderado) {
            $grupos[$apoderado->id] = $apoderado->gruposIds();
        }

        return view('livewire.panel.apoderados-por-validar', compact('pendientes', 'grupos'));
    }
}
