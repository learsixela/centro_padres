<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoSolicitud;
use App\Models\SolicitudCorreccion;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use App\Services\SolicitudCorreccionService;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Bandeja de solicitudes de corrección y cambio de apoderado (solo admin). */
#[Layout('layouts.app')]
#[Title('Solicitudes de corrección')]
class SolicitudesCorreccion extends Component
{
    use WithPagination;

    #[Url]
    public string $estado = 'pendiente';

    public ?int $abierta = null;

    /** @var list<string> */
    public array $campos = [];

    public string $comentario = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', SolicitudCorreccion::class);
    }

    public function abrir(int $id): void
    {
        $this->abierta = $this->abierta === $id ? null : $id;
        $this->reset('campos', 'comentario');
        $this->resetErrorBag();
    }

    public function aprobar(SolicitudCorreccionService $servicio): void
    {
        $solicitud = SolicitudCorreccion::findOrFail($this->abierta);
        $this->authorize('resolver', $solicitud);
        $this->validate(['comentario' => ['nullable', 'string', 'max:1000']]);

        try {
            $servicio->aprobar($solicitud, auth()->user(), $this->campos, $this->comentario ?: null);
        } catch (InvalidArgumentException $e) {
            $this->addError('comentario', $e->getMessage());

            return;
        } catch (ApoderadoYaRegistrado) {
            $this->addError('comentario', 'El documento propuesto ya pertenece a otro apoderado.');

            return;
        }

        $this->reset('abierta', 'campos', 'comentario');
        session()->flash('status', "Solicitud #{$solicitud->id} aprobada.");
    }

    public function rechazar(SolicitudCorreccionService $servicio): void
    {
        $solicitud = SolicitudCorreccion::findOrFail($this->abierta);
        $this->authorize('resolver', $solicitud);
        $this->validate(['comentario' => ['required', 'string', 'min:5', 'max:1000']], [], ['comentario' => 'comentario']);

        try {
            $servicio->rechazar($solicitud, auth()->user(), $this->comentario);
        } catch (InvalidArgumentException $e) {
            $this->addError('comentario', $e->getMessage());

            return;
        }

        $this->reset('abierta', 'campos', 'comentario');
        session()->flash('status', "Solicitud #{$solicitud->id} rechazada.");
    }

    public function render()
    {
        $solicitudes = SolicitudCorreccion::query()
            ->with(['apoderado', 'revisor:id,name'])
            ->when($this->estado !== '', fn ($q) => $q->where('estado', $this->estado))
            ->orderByDesc('created_at')
            ->paginate(20);

        $grupos = [];
        foreach ($solicitudes as $s) {
            $grupos[$s->id] = $s->apoderado?->gruposIds() ?? collect();
        }

        return view('livewire.admin.solicitudes-correccion', [
            'solicitudes' => $solicitudes,
            'grupos' => $grupos,
            'estados' => EstadoSolicitud::cases(),
        ]);
    }
}
