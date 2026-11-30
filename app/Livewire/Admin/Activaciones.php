<?php

namespace App\Livewire\Admin;

use App\Enums\EstadoApoderado;
use App\Models\Apoderado;
use App\Services\ActivacionService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Envío masivo de enlaces de activación a los apoderados importados. Lo
 * dispara manualmente un administrador (pregunta abierta 4).
 */
#[Layout('layouts.app')]
#[Title('Activación de cuentas')]
class Activaciones extends Component
{
    public ?array $resultado = null;

    public function mount(): void
    {
        Gate::authorize('administrar');
    }

    public function enviar(ActivacionService $activacion): void
    {
        Gate::authorize('administrar');

        $this->resultado = $activacion->envioMasivo(auth()->user());
    }

    public function render()
    {
        $base = Apoderado::query()->whereIn('estado', [EstadoApoderado::Importado, EstadoApoderado::Activo]);

        return view('livewire.admin.activaciones', [
            'sinCuentaConCorreo' => (clone $base)->whereNull('user_id')->whereNotNull('email')->count(),
            'sinCorreo' => (clone $base)->whereNull('user_id')->whereNull('email')->count(),
            'conCuenta' => Apoderado::query()->whereNotNull('user_id')->count(),
        ]);
    }
}
