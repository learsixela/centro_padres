<?php

namespace App\Livewire\Publico;

use App\Models\GrupoFamiliar;
use App\Models\LibroCatalogo;
use App\Services\Parametros;
use App\Services\PedidoLibrosService;
use App\Services\Pedidos\PedidoException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Elección de libros desde el enlace firmado que llega al correo
 * registrado (ruta con middleware `signed`). El grupo y el vencimiento van
 * bloqueados en el componente: las acciones posteriores no pueden cambiar
 * de grupo ni extender el plazo del enlace.
 */
#[Layout('layouts.guest')]
#[Title('Elegir libros')]
class PedidoLibros extends Component
{
    #[Locked]
    public int $grupoId;

    #[Locked]
    public int $expira;

    /** [hijo_id => [libro_id => bool]] */
    public array $seleccion = [];

    #[Locked]
    public ?array $creado = null;

    public function mount(int $grupo, ?int $expira = null): void
    {
        abort_unless(GrupoFamiliar::query()->whereKey($grupo)->exists(), 404);

        $this->grupoId = $grupo;
        $this->expira = $expira ?? (int) request()->query('expires');
    }

    private function grupo(): GrupoFamiliar
    {
        return GrupoFamiliar::query()->findOrFail($this->grupoId);
    }

    /** [hijo_id => [libro_id, …]] con lo marcado. */
    private function marcados(): array
    {
        return collect($this->seleccion)
            ->map(fn ($libros) => collect($libros)->filter()->keys()->map(fn ($id) => (int) $id)->all())
            ->filter()
            ->all();
    }

    public function confirmar(PedidoLibrosService $pedidos): void
    {
        $this->resetErrorBag();
        if ($this->expira < now()->timestamp) {
            $this->addError('seleccion', 'El enlace venció. Pide uno nuevo desde "Comprar libros".');

            return;
        }

        try {
            $pedido = $pedidos->crear($this->grupo(), $this->marcados(), null);
        } catch (PedidoException $e) {
            $this->addError('seleccion', $e->getMessage());

            return;
        }

        $this->creado = ['numero' => $pedido->numero(), 'total' => $pedido->total];
        $this->reset('seleccion');
    }

    public function otroPedido(): void
    {
        $this->creado = null;
    }

    public function render(PedidoLibrosService $pedidos, Parametros $parametros)
    {
        $grupo = $this->grupo();
        $ids = collect($this->marcados())->flatten();
        $precios = LibroCatalogo::query()->whereIn('id', $ids->unique())->pluck('precio', 'id');

        return view('livewire.publico.pedido-libros', [
            'grupo' => $grupo,
            'bloqueo' => $pedidos->bloqueoCompra($grupo),
            'opciones' => $pedidos->opciones($grupo),
            'total' => (int) $ids->sum(fn ($id) => $precios[$id] ?? 0),
            'datosTransferencia' => $parametros->datosTransferencia(),
        ]);
    }
}
