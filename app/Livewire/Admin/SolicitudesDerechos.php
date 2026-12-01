<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoDerecho;
use App\Models\SolicitudDerecho;
use App\Services\DerechosService;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Bandeja de solicitudes de derechos con plazo de respuesta (§12, administrador). */
#[Layout('layouts.app')]
#[Title('Solicitudes de derechos')]
class SolicitudesDerechos extends Component
{
    use WithPagination;

    #[Url]
    public string $estado = 'pendiente';

    public ?int $abierta = null;

    public string $respuesta = '';

    public bool $adjuntarDatos = false;

    public bool $anonimizar = false;

    public function mount(): void
    {
        Gate::authorize('viewAny', SolicitudDerecho::class);
    }

    public function updatingEstado(): void
    {
        $this->resetPage();
        $this->reset('abierta');
    }

    public function abrir(int $id): void
    {
        $this->abierta = $this->abierta === $id ? null : $id;
        $this->reset('respuesta', 'adjuntarDatos', 'anonimizar');
        $this->resetErrorBag();
    }

    public function responder(DerechosService $derechos): void
    {
        $solicitud = SolicitudDerecho::query()->findOrFail($this->abierta);
        $this->authorize('responder', $solicitud);
        $this->validate(['respuesta' => ['required', 'string', 'min:10', 'max:5000']]);

        try {
            $derechos->responder($solicitud, auth()->user(), $this->respuesta, $this->adjuntarDatos, $this->anonimizar);
        } catch (InvalidArgumentException $e) {
            $this->addError('respuesta', $e->getMessage());

            return;
        }

        $this->reset('abierta', 'respuesta', 'adjuntarDatos', 'anonimizar');
        session()->flash('status', 'Respuesta enviada al correo registrado.');
    }

    public function render()
    {
        return view('livewire.admin.solicitudes-derechos', [
            'solicitudes' => SolicitudDerecho::query()
                ->when($this->estado !== 'todas', fn ($q) => $q->where('estado', $this->estado))
                ->with(['apoderado:id,nombre,email,anonimizado_at', 'respondidaPor:id,name'])
                ->orderBy('plazo_respuesta')
                ->paginate(20),
            'estados' => EstadoDerecho::cases(),
        ]);
    }
}
