<?php

namespace App\Livewire\Panel;

use App\Models\AnioEscolar;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Panel')]
class Inicio extends Component
{
    public function render()
    {
        return view('livewire.panel.inicio', [
            'anio' => AnioEscolar::activo(),
        ]);
    }
}
