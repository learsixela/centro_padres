<?php

namespace App\Livewire\Seguridad;

use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Configuración del 2FA TOTP (Fortify). Obligatorio para el personal.
 * La ruta exige confirmar la contraseña (middleware password.confirm).
 */
#[Layout('layouts.app')]
#[Title('Verificación en dos pasos')]
class DosFactores extends Component
{
    public string $codigo = '';

    public bool $mostrarCodigosRecuperacion = false;

    public function habilitar(EnableTwoFactorAuthentication $habilitar): void
    {
        $habilitar(auth()->user());
        $this->reset('codigo');
    }

    public function confirmar(ConfirmTwoFactorAuthentication $confirmar): void
    {
        $this->validate(['codigo' => 'required|string']);

        try {
            $confirmar(auth()->user(), preg_replace('/\s+/', '', $this->codigo));
        } catch (ValidationException) {
            throw ValidationException::withMessages(['codigo' => 'El código no es válido. Revisa la hora de tu teléfono e inténtalo de nuevo.']);
        }

        $this->reset('codigo');
        $this->mostrarCodigosRecuperacion = true;
        session()->flash('status', 'Verificación en dos pasos activada.');
    }

    public function regenerarCodigos(GenerateNewRecoveryCodes $generar): void
    {
        $generar(auth()->user());
        $this->mostrarCodigosRecuperacion = true;
    }

    /** Cancelar una configuración a medio terminar, o desactivar (solo apoderados). */
    public function deshabilitar(DisableTwoFactorAuthentication $deshabilitar): void
    {
        $user = auth()->user();

        if ($user->esPersonal() && $user->hasEnabledTwoFactorAuthentication()) {
            abort(403, 'El personal del Centro de Padres debe mantener la verificación en dos pasos activa.');
        }

        $deshabilitar($user);
        $this->reset('codigo', 'mostrarCodigosRecuperacion');
    }

    public function render()
    {
        $user = auth()->user()->fresh();

        return view('livewire.seguridad.dos-factores', [
            'user' => $user,
            'pendienteConfirmar' => $user->two_factor_secret && ! $user->two_factor_confirmed_at,
            'activo' => $user->hasEnabledTwoFactorAuthentication(),
        ]);
    }
}
