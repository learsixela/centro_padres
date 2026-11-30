<?php

namespace App\Livewire\Apoderado;

use App\Services\ConsentimientoService;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Nueva aceptación cuando cambia la versión de la política (§12). */
#[Layout('layouts.app')]
#[Title('Política de privacidad')]
class Consentimiento extends Component
{
    public bool $acepta = false;

    public function aceptar(ConsentimientoService $consentimientos): void
    {
        $apoderado = auth()->user()->apoderado ?? abort(403);

        $this->validate(['acepta' => ['accepted']], ['acepta.accepted' => 'Debes aceptar la política para continuar.']);

        $consentimientos->registrar($apoderado);

        $this->redirectRoute('inicio', navigate: true);
    }

    public function render(ConsentimientoService $consentimientos)
    {
        return view('livewire.apoderado.consentimiento', ['version' => $consentimientos->versionVigente()]);
    }
}
