<?php

namespace App\Livewire\Panel;

use App\Enums\EstadoPago;
use App\Enums\MedioPago;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Models\PedidoLibros;
use App\Services\Pagos\PagoException;
use App\Services\PagoService;
use App\Services\PedidoLibrosService;
use App\Services\Pedidos\PedidoException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Pedidos de libros del grupo en la ficha (§10): comprar en nombre del
 * apoderado, registrar y confirmar pagos, entregar y anular con motivo.
 */
class PedidosGrupo extends Component
{
    #[Locked]
    public int $grupoId;

    /** [hijo_id => [libro_id => bool]] */
    public array $seleccion = [];

    /** Formulario de pago */
    public ?int $pagoPedidoId = null;

    public string $medio = 'efectivo';

    public string $monto = '';

    public string $fecha = '';

    public string $comprobante = '';

    /** ['tipo' => pedido|pago, 'id' => int] */
    public ?array $anulando = null;

    public string $motivo = '';

    public function mount(int $grupoId): void
    {
        $this->grupoId = $grupoId;
        $this->fecha = now()->toDateString();
    }

    private function grupo(): GrupoFamiliar
    {
        return GrupoFamiliar::withTrashed()->findOrFail($this->grupoId);
    }

    private function pedidoDelGrupo(?int $id): PedidoLibros
    {
        return PedidoLibros::query()->where('grupo_familiar_id', $this->grupoId)->whereKey($id)->first() ?? abort(404);
    }

    private function pagoDelGrupo(int $id): Pago
    {
        return Pago::query()->whereKey($id)
            ->whereHas('pedido', fn ($q) => $q->where('grupo_familiar_id', $this->grupoId))
            ->first() ?? abort(404);
    }

    public function crearPedido(PedidoLibrosService $pedidos): void
    {
        $this->resetErrorBag();
        $this->authorize('create', PedidoLibros::class);

        $marcados = collect($this->seleccion)
            ->map(fn ($libros) => collect($libros)->filter()->keys()->map(fn ($id) => (int) $id)->all())
            ->filter()
            ->all();

        try {
            $pedido = $pedidos->crear($this->grupo(), $marcados, auth()->user());
        } catch (PedidoException $e) {
            $this->addError('seleccion', $e->getMessage());

            return;
        }

        $this->reset('seleccion');
        $this->pagoPedidoId = $pedido->id;
        $this->monto = (string) $pedido->total;
        session()->flash('status', "Pedido {$pedido->numero()} creado. Se envió el detalle a los apoderados.");
    }

    public function registrarPago(PagoService $pagos): void
    {
        $this->resetErrorBag();
        $pedido = $this->pedidoDelGrupo($this->pagoPedidoId);
        $this->authorize('create', Pago::class);
        $medio = MedioPago::tryFrom($this->medio);

        $this->validate([
            'medio' => ['required', Rule::enum(MedioPago::class)],
            'monto' => ['required', 'integer', 'min:1'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'comprobante' => [$medio?->requiereComprobante() ? 'required' : 'nullable', 'string', 'max:50'],
        ], [
            'comprobante.required' => $medio?->esPos() ? 'El voucher es obligatorio para POS.' : 'El número de operación es obligatorio.',
        ]);

        try {
            $pagos->registrar($pedido, (int) $this->monto, $medio, Carbon::parse($this->fecha), $this->comprobante ?: null, auth()->user());
        } catch (PagoException $e) {
            $this->addError('monto', $e->getMessage());

            return;
        }

        $this->reset('monto', 'comprobante', 'pagoPedidoId');
        $this->medio = 'efectivo';
        session()->flash('status', 'Pago registrado. Se envió el recibo a los apoderados.');
    }

    public function confirmarPago(int $id, PagoService $pagos): void
    {
        $pago = $this->pagoDelGrupo($id);
        $this->authorize('confirmar', $pago);

        try {
            $pagos->confirmar($pago, auth()->user());
            session()->flash('status', 'Transferencia confirmada. Se envió el recibo.');
        } catch (PagoException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function entregar(int $id, PedidoLibrosService $pedidos): void
    {
        $pedido = $this->pedidoDelGrupo($id);
        $this->authorize('entregar', $pedido);

        try {
            $pedidos->entregar($pedido, auth()->user());
            session()->flash('status', "Pedido {$pedido->numero()} marcado como entregado.");
        } catch (PedidoException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function pedirAnulacion(int $id): void
    {
        $this->pedidoDelGrupo($id);
        $this->anulando = ['tipo' => 'pedido', 'id' => $id];
        $this->reset('motivo');
        $this->resetErrorBag();
    }

    public function pedirAnulacionPago(int $id): void
    {
        $this->authorize('anular', $this->pagoDelGrupo($id));
        $this->anulando = ['tipo' => 'pago', 'id' => $id];
        $this->reset('motivo');
        $this->resetErrorBag();
    }

    public function cancelar(): void
    {
        $this->reset('anulando', 'motivo');
    }

    public function anular(PedidoLibrosService $pedidos, PagoService $pagos): void
    {
        $this->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']]);

        try {
            if (($this->anulando['tipo'] ?? null) === 'pago') {
                $pago = $this->pagoDelGrupo($this->anulando['id']);
                $this->authorize('anular', $pago);
                $pagos->anular($pago, auth()->user(), $this->motivo);
                session()->flash('status', 'Pago anulado.');
            } else {
                $pedido = $this->pedidoDelGrupo($this->anulando['id'] ?? null);
                $this->authorize('anular', $pedido);
                $pedidos->anular($pedido, auth()->user(), $this->motivo);
                session()->flash('status', "Pedido {$pedido->numero()} anulado.");
            }
        } catch (PedidoException|PagoException $e) {
            $this->addError('motivo', $e->getMessage());

            return;
        }

        $this->reset('anulando', 'motivo');
    }

    #[On('grupo-actualizado')]
    public function refrescar(): void {}

    public function render(PedidoLibrosService $servicio)
    {
        $grupo = $this->grupo();
        $bloqueo = $servicio->bloqueoCompra($grupo);

        $pedidos = PedidoLibros::query()
            ->where('grupo_familiar_id', $this->grupoId)
            ->with([
                'items.hijo:id,nombre', 'items.libro.nivel', 'creadoPor:id,name', 'anuladoPor:id,name', 'entregadoPor:id,name',
                'pagos' => fn ($q) => $q->with(['informadoPor:id,name', 'confirmadoPor:id,name', 'anuladoPor:id,name'])->orderByDesc('id'),
            ])
            ->orderByDesc('id')
            ->get();

        return view('livewire.panel.pedidos-grupo', [
            'grupo' => $grupo,
            'bloqueo' => $bloqueo,
            'opciones' => $bloqueo ? collect() : $servicio->opciones($grupo),
            'pedidos' => $pedidos,
            'resumenes' => $pedidos->mapWithKeys(fn (PedidoLibros $p) => [$p->id => $servicio->resumen($p)]),
            'medios' => MedioPago::opciones(),
            'porConfirmar' => EstadoPago::PorConfirmar,
        ]);
    }
}
