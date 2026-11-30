<?php

namespace App\Livewire\Admin;

use App\Models\Auditoria as RegistroAuditoria;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.app')]
#[Title('Auditoría')]
class Auditoria extends Component
{
    use WithPagination;

    #[Url]
    public string $accion = '';

    #[Url]
    public string $entidad = '';

    #[Url]
    public string $usuario = '';

    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    public ?int $detalle = null;

    public function mount(): void
    {
        $this->authorize('viewAny', RegistroAuditoria::class);
    }

    public function updating($propiedad): void
    {
        if (in_array($propiedad, ['accion', 'entidad', 'usuario', 'desde', 'hasta'], true)) {
            $this->resetPage();
        }
    }

    public function verDetalle(int $id): void
    {
        $this->detalle = $this->detalle === $id ? null : $id;
    }

    public function render()
    {
        $this->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $registros = RegistroAuditoria::query()
            ->with('user:id,name')
            ->when($this->accion !== '', fn ($q) => $q->where('accion', $this->accion))
            ->when($this->entidad !== '', fn ($q) => $q->where('entidad', $this->entidad))
            ->when($this->usuario !== '', fn ($q) => $q->where('user_id', $this->usuario))
            ->when($this->desde !== '', fn ($q) => $q->where('created_at', '>=', $this->desde.' 00:00:00'))
            ->when($this->hasta !== '', fn ($q) => $q->where('created_at', '<=', $this->hasta.' 23:59:59'))
            ->orderByDesc('id')
            ->paginate(50);

        return view('livewire.admin.auditoria', [
            'registros' => $registros,
            'acciones' => RegistroAuditoria::query()->distinct()->orderBy('accion')->pluck('accion'),
            'entidades' => RegistroAuditoria::query()->whereNotNull('entidad')->distinct()->orderBy('entidad')->pluck('entidad'),
            'usuarios' => User::query()->where('rol', '!=', 'apoderado')->orderBy('name')->pluck('name', 'id'),
        ]);
    }
}
