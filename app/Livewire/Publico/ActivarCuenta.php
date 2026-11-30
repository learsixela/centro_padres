<?php

namespace App\Livewire\Publico;

use App\Enums\TipoDocumento;
use App\Rules\DocumentoValido;
use App\Services\ActivacionService;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

/**
 * Activación por enlace (token de un solo uso, 72 h). El RUT es
 * obligatorio para activar (§3).
 */
#[Layout('layouts.guest')]
#[Title('Activar cuenta')]
class ActivarCuenta extends Component
{
    #[Locked]
    public string $token = '';

    #[Locked]
    public bool $valido = false;

    #[Locked]
    public string $nombre = '';

    public string $tipo_documento = 'rut';

    public string $documento = '';

    public string $password = '';

    public string $password_confirmation = '';

    public bool $acepta_politica = false;

    public bool $duplicado = false;

    public function mount(string $token, ActivacionService $activacion): void
    {
        $this->token = $token;
        $registro = $activacion->buscarVigente($token);

        $this->valido = $registro !== null;
        $this->nombre = $registro?->apoderado?->nombre ?? '';
    }

    public function activar(ActivacionService $activacion): void
    {
        $clave = 'activar|'.request()->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('documento', 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.');

            return;
        }

        $registro = $activacion->buscarVigente($this->token);

        if (! $registro) {
            $this->valido = false;

            return;
        }

        $tipo = TipoDocumento::tryFrom($this->tipo_documento);

        $this->validate([
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => ['required', 'string', 'max:30', new DocumentoValido($tipo)],
            'password' => ['required', 'confirmed', Password::min(10)],
            'acepta_politica' => ['accepted'],
        ], ['acepta_politica.accepted' => 'Debes aceptar la política de privacidad.'], ['tipo_documento' => 'tipo de documento']);

        RateLimiter::hit($clave, 60);

        try {
            $user = $activacion->activar($registro, $tipo, $this->documento, $this->password);
        } catch (ApoderadoYaRegistrado $e) {
            Session::put('correccion', [
                'apoderado_id' => $e->existente?->id,
                'nombre' => $registro->apoderado->nombre,
                'email' => (string) $registro->apoderado->email,
                'propuestos' => [
                    'nombre' => $registro->apoderado->nombre,
                    'email' => $registro->apoderado->email,
                    'tipo_documento' => $tipo->value,
                    'documento' => $this->documento,
                ],
                'expira' => now()->addMinutes(30)->getTimestamp(),
            ]);
            $this->duplicado = true;

            return;
        } catch (InvalidArgumentException|RuntimeException $e) {
            $this->addError('documento', $e->getMessage());

            return;
        }

        Auth::login($user);
        Session::regenerate();

        $this->redirectRoute('inicio', navigate: true);
    }

    public function render()
    {
        return view('livewire.publico.activar-cuenta', ['tipos' => TipoDocumento::cases()]);
    }
}
