<?php

namespace App\Livewire\Panel;

use App\Enums\EstadoPago;
use App\Models\Pago;
use App\Services\Pagos\PagoException;
use App\Services\PagoService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Bandeja "Transferencias por validar" (regla 3). */
#[Layout('layouts.app')]
#[Title('Transferencias por validar')]
class Transferencias extends Component
{
    use WithPagination;

    public ?int $rechazando = null;

    public string $motivo = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Pago::class);
    }

    private function pendiente(int $id): Pago
    {
        return Pago::query()->whereNotNull('cuota_id')->where('estado', EstadoPago::PorConfirmar)->findOrFail($id);
    }

    public function confirmar(int $id, PagoService $pagos): void
    {
        $pago = $this->pendiente($id);
        $this->authorize('confirmar', $pago);

        try {
            $pagos->confirmar($pago, auth()->user());
            session()->flash('status', 'Transferencia confirmada. Se envió el recibo.');
        } catch (PagoException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function rechazar(PagoService $pagos): void
    {
        $pago = $this->pendiente($this->rechazando);
        $this->authorize('rechazar', $pago);
        $this->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']]);

        $pagos->rechazar($pago, auth()->user(), $this->motivo);

        $this->reset('rechazando', 'motivo');
        session()->flash('status', 'Transferencia rechazada. Se avisó a los apoderados.');
    }

    public function render()
    {
        return view('livewire.panel.transferencias', [
            'pagos' => Pago::query()
                ->whereNotNull('cuota_id')
                ->where('estado', EstadoPago::PorConfirmar)
                ->with(['cuota.grupoFamiliar', 'informadoPor:id,name'])
                ->orderBy('fecha_pago')
                ->paginate(30),
        ]);
    }
}
