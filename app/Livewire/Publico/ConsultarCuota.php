<?php

namespace App\Livewire\Publico;

use App\Enums\TipoDocumento;
use App\Mail\EstadoCuota;
use App\Rules\DocumentoValido;
use App\Services\IdentificacionApoderadoService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Consultar mi cuota": el estado y los recibos se envían SOLO al correo
 * registrado. En pantalla nunca se muestran datos (los apoderados no
 * tienen cuenta).
 */
#[Layout('layouts.guest')]
#[Title('Consultar mi cuota')]
class ConsultarCuota extends Component
{
    public string $email = '';

    public string $tipo_documento = 'rut';

    public string $documento = '';

    public bool $enviado = false;

    public function consultar(IdentificacionApoderadoService $identificacion): void
    {
        $clave = 'consultar-cuota|'.request()->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('email', 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.');

            return;
        }

        $this->email = trim($this->email);
        $tipo = TipoDocumento::tryFrom($this->tipo_documento);

        $this->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => ['nullable', 'string', 'max:30', new DocumentoValido($tipo)],
        ]);

        RateLimiter::hit($clave, 60);

        // Además, como mucho un correo por dirección cada 10 minutos (evita usarlo para molestar).
        $claveCorreo = 'consultar-cuota-correo|'.mb_strtolower($this->email);

        $apoderados = $identificacion->identificar($this->email, $tipo, $this->documento ?: null);
        $grupos = $identificacion->grupos($apoderados);

        if ($grupos->isNotEmpty() && ! RateLimiter::tooManyAttempts($claveCorreo, 1)) {
            RateLimiter::hit($claveCorreo, 600);
            Mail::to(mb_strtolower($this->email))->queue(new EstadoCuota($grupos->all()));
        }

        $this->reset('documento');
        $this->enviado = true;
    }

    public function render()
    {
        return view('livewire.publico.consultar-cuota', ['tipos' => TipoDocumento::cases()]);
    }
}
