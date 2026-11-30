<?php

namespace App\Livewire\Panel;

use App\Models\Apoderado;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Registros eliminados (soft delete) con su motivo; se pueden restaurar
 * con motivo. Nunca hay borrado físico desde la app (regla 10).
 */
#[Layout('layouts.app')]
#[Title('Papelera')]
class Papelera extends Component
{
    use WithPagination;

    private const TIPOS = [
        'grupos' => GrupoFamiliar::class,
        'apoderados' => Apoderado::class,
        'hijos' => Hijo::class,
    ];

    #[Url]
    public string $tipo = 'grupos';

    public ?int $restaurando = null;

    public string $motivo = '';

    public function mount(): void
    {
        Gate::authorize('acceder-panel');
    }

    public function updatingTipo(): void
    {
        $this->resetPage();
        $this->reset('restaurando', 'motivo');
    }

    public function restaurar(): void
    {
        $clase = self::TIPOS[$this->tipo] ?? abort(400);
        $modelo = $clase::onlyTrashed()->findOrFail($this->restaurando);
        $this->authorize('restore', $modelo);

        $this->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']]);

        if ($modelo instanceof Hijo && $modelo->grupoFamiliar()->doesntExist()) {
            $this->addError('motivo', 'Primero restaura el grupo familiar de este hijo.');

            return;
        }

        $modelo->restaurarConMotivo($this->motivo);

        // Al eliminar un apoderado se desactivó su cuenta: se reactiva al restaurarlo.
        if ($modelo instanceof Apoderado) {
            $modelo->user?->update(['activo' => true]);
        }

        $this->reset('restaurando', 'motivo');
        session()->flash('status', 'Registro restaurado.');
    }

    public function render()
    {
        $clase = self::TIPOS[$this->tipo] ?? GrupoFamiliar::class;

        $registros = $clase::onlyTrashed()
            ->with('eliminadoPor:id,name')
            ->orderByDesc('deleted_at')
            ->paginate(25);

        return view('livewire.panel.papelera', compact('registros'));
    }
}
