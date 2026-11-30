<?php

namespace App\Livewire\Panel;

use App\Models\Pago;
use App\Services\CuadreService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Cuadre diario')]
class Cuadre extends Component
{
    #[Url]
    public string $desde = '';

    #[Url]
    public string $hasta = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Pago::class);

        $this->desde = $this->desde ?: now()->toDateString();
        $this->hasta = $this->hasta ?: now()->toDateString();
    }

    public function render(CuadreService $cuadre)
    {
        $this->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
        ], [], ['desde' => 'desde', 'hasta' => 'hasta']);

        return view('livewire.panel.cuadre', [
            'datos' => $cuadre->calcular(Carbon::parse($this->desde), Carbon::parse($this->hasta)),
        ]);
    }
}
