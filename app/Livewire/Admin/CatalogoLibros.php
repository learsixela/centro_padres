<?php

namespace App\Livewire\Admin;

use App\Models\AnioEscolar;
use App\Models\LibroCatalogo;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Catálogo de libros del año activo (§10, administrador): precio y si se
 * ofrece. Un cambio de precio no altera pedidos ya creados (precio copiado).
 */
#[Layout('layouts.app')]
#[Title('Catálogo de libros')]
class CatalogoLibros extends Component
{
    /** [id => ['precio' => string, 'activo' => bool]] */
    public array $libros = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', LibroCatalogo::class);

        foreach ($this->consulta()->get() as $libro) {
            $this->libros[$libro->id] = ['precio' => (string) $libro->precio, 'activo' => $libro->activo];
        }
    }

    private function consulta()
    {
        return LibroCatalogo::query()
            ->where('anio_escolar_id', AnioEscolar::activo()?->id)
            ->join('niveles', 'niveles.id', '=', 'libros_catalogo.nivel_id')
            ->orderBy('niveles.orden')->orderBy('libros_catalogo.asignatura')
            ->select('libros_catalogo.*')
            ->with('nivel');
    }

    public function guardar(int $id): void
    {
        $libro = LibroCatalogo::query()->findOrFail($id);
        $this->authorize('update', $libro);

        $this->validate([
            "libros.{$id}.precio" => ['required', 'integer', 'min:1', 'max:10000000'],
            "libros.{$id}.activo" => ['boolean'],
        ], [], ["libros.{$id}.precio" => 'precio']);

        $libro->update([
            'precio' => (int) $this->libros[$id]['precio'],
            'activo' => (bool) $this->libros[$id]['activo'],
        ]);

        session()->flash('status', 'Libro actualizado.');
    }

    public function render()
    {
        return view('livewire.admin.catalogo-libros', [
            'anio' => AnioEscolar::activo(),
            'catalogo' => $this->consulta()->get(),
        ]);
    }
}
