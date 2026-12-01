<?php

namespace App\Livewire\Publico;

use App\Enums\TipoDerecho;
use App\Enums\TipoDocumento;
use App\Rules\DocumentoValido;
use App\Services\ConsentimientoService;
use App\Services\DerechosService;
use App\Services\IdentificacionApoderadoService;
use App\Services\Parametros;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * "Mis datos" (§10, §12): ejercer los derechos del titular sin cuenta. La
 * pantalla responde siempre lo mismo; el acuse y la respuesta llegan solo
 * al correo registrado.
 */
#[Layout('layouts.guest')]
#[Title('Mis datos')]
class MisDatos extends Component
{
    public string $email = '';

    public string $tipo_documento = 'rut';

    public string $documento = '';

    public string $tipo = 'acceso';

    public string $detalle = '';

    public bool $acepta_politica = false;

    public bool $enviado = false;

    public function enviar(IdentificacionApoderadoService $identificacion, DerechosService $derechos, ConsentimientoService $consentimientos): void
    {
        $clave = 'mis-datos|'.request()->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('email', 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.');

            return;
        }

        $this->email = trim($this->email);
        $tipoDocumento = TipoDocumento::tryFrom($this->tipo_documento);

        $this->validate([
            'email' => ['required', 'email:rfc', 'max:190'],
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => ['nullable', 'string', 'max:30', new DocumentoValido($tipoDocumento)],
            'tipo' => ['required', Rule::enum(TipoDerecho::class)],
            'detalle' => ['nullable', 'string', 'max:2000'],
            'acepta_politica' => ['accepted'],
        ], ['acepta_politica.accepted' => 'Debes aceptar la política de privacidad.'], ['tipo' => 'derecho']);

        RateLimiter::hit($clave, 60);

        foreach ($identificacion->identificar($this->email, $tipoDocumento, $this->documento ?: null) as $apoderado) {
            $derechos->crear($apoderado, TipoDerecho::from($this->tipo), $this->detalle ?: null);

            if (! $consentimientos->tieneVigente($apoderado)) {
                $consentimientos->registrar($apoderado);
            }
        }

        $this->reset('documento', 'detalle', 'acepta_politica');
        $this->enviado = true;
    }

    public function render(Parametros $parametros)
    {
        return view('livewire.publico.mis-datos', [
            'tiposDocumento' => TipoDocumento::cases(),
            'derechos' => TipoDerecho::cases(),
            'plazo' => $parametros->entero('plazo_respuesta_derechos_dias'),
        ]);
    }
}
