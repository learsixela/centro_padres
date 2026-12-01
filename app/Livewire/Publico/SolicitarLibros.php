<?php

namespace App\Livewire\Publico;

use App\Enums\TipoDocumento;
use App\Mail\AccesoLibros;
use App\Rules\DocumentoValido;
use App\Services\IdentificacionApoderadoService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Comprar libros" (público): los apoderados no tienen cuenta, así que se
 * identifican con el correo registrado (y su documento, si lo tiene) y
 * reciben en ese correo un enlace firmado y temporal para elegir los
 * libros. La pantalla responde siempre lo mismo.
 */
#[Layout('layouts.guest')]
#[Title('Comprar libros')]
class SolicitarLibros extends Component
{
    public string $email = '';

    public string $tipo_documento = 'rut';

    public string $documento = '';

    public bool $enviado = false;

    public function solicitar(IdentificacionApoderadoService $identificacion): void
    {
        $clave = 'solicitar-libros|'.request()->ip();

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

        $apoderados = $identificacion->identificar($this->email, $tipo, $this->documento ?: null);
        $grupos = $identificacion->grupos($apoderados);

        // Como mucho un correo por dirección cada 10 minutos.
        $claveCorreo = 'solicitar-libros-correo|'.mb_strtolower($this->email);

        if ($grupos->isNotEmpty() && ! RateLimiter::tooManyAttempts($claveCorreo, 1)) {
            RateLimiter::hit($claveCorreo, 600);
            Mail::to(mb_strtolower($this->email))->queue(new AccesoLibros($grupos->all()));
        }

        $this->reset('documento');
        $this->enviado = true;
    }

    public function render()
    {
        return view('livewire.publico.solicitar-libros', ['tipos' => TipoDocumento::cases()]);
    }
}
