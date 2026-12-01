<?php

namespace App\Livewire\Publico;

use App\Enums\TipoDocumento;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Rules\DocumentoValido;
use App\Services\ConsentimientoService;
use App\Services\IdentificacionApoderadoService;
use App\Services\Pagos\PagoException;
use App\Services\PagoService;
use App\Services\Parametros;
use App\Services\PedidoLibrosService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Formulario público "Informar transferencia" (regla 3). La transferencia
 * nace `por_confirmar` y un ejecutivo la valida contra la cartola. La
 * respuesta en pantalla es siempre la misma: no revela si el correo o el
 * documento están registrados.
 */
#[Layout('layouts.guest')]
#[Title('Informar transferencia')]
class InformarTransferencia extends Component
{
    /** cuota | libros (se imputa al pedido pendiente de pago más antiguo del grupo) */
    public string $concepto = 'cuota';

    public string $email = '';

    public string $tipo_documento = 'rut';

    public string $documento = '';

    public string $fecha = '';

    public string $monto = '';

    public string $nro_operacion = '';

    public bool $acepta_politica = false;

    public bool $enviado = false;

    public function mount(): void
    {
        $this->fecha = now()->toDateString();
    }

    public function informar(IdentificacionApoderadoService $identificacion, PagoService $pagos, PedidoLibrosService $pedidos, ConsentimientoService $consentimientos): void
    {
        $clave = 'informar-transferencia|'.request()->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('email', 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.');

            return;
        }

        $this->email = trim($this->email);
        $tipo = TipoDocumento::tryFrom($this->tipo_documento);

        $this->validate([
            'concepto' => ['required', Rule::in(['cuota', 'libros'])],
            'email' => ['required', 'email:rfc', 'max:190'],
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => ['nullable', 'string', 'max:30', new DocumentoValido($tipo)],
            'fecha' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            'monto' => ['required', 'integer', 'min:1', 'max:10000000'],
            'nro_operacion' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-\s]+$/'],
            'acepta_politica' => ['accepted'],
        ], ['acepta_politica.accepted' => 'Debes aceptar la política de privacidad.'], [
            'nro_operacion' => 'número de operación',
            'fecha' => 'fecha de la transferencia',
        ]);

        RateLimiter::hit($clave, 60);

        $apoderados = $identificacion->identificar($this->email, $tipo, $this->documento ?: null);
        $grupos = $identificacion->grupos($apoderados);
        $anio = AnioEscolar::activo();

        // Solo si identifica exactamente un grupo con cuota (o pedido pendiente) del año activo.
        if ($anio && $grupos->count() === 1) {
            $destino = $this->concepto === 'libros'
                ? $pedidos->pendienteDelGrupo($grupos->first())
                : Cuota::query()->where('grupo_familiar_id', $grupos->first())->where('anio_escolar_id', $anio->id)->first();

            if ($destino) {
                try {
                    $pagos->informarTransferencia($destino, (int) $this->monto, Carbon::parse($this->fecha), $this->nro_operacion);

                    foreach ($apoderados as $apoderado) {
                        if (! $consentimientos->tieneVigente($apoderado)) {
                            $consentimientos->registrar($apoderado);
                        }
                    }
                } catch (PagoException) {
                    // N.° de operación repetido u otro error: la respuesta es la misma.
                }
            }
        }

        $this->reset('documento', 'monto', 'nro_operacion', 'acepta_politica', 'concepto');
        $this->enviado = true;
    }

    public function render(Parametros $parametros)
    {
        return view('livewire.publico.informar-transferencia', [
            'tipos' => TipoDocumento::cases(),
            'cuenta' => collect([
                'Banco' => $parametros->get('transferencia_banco'),
                'Tipo de cuenta' => $parametros->get('transferencia_tipo_cuenta'),
                'N.° de cuenta' => $parametros->get('transferencia_numero_cuenta'),
                'Titular' => $parametros->get('transferencia_titular'),
                'RUT' => $parametros->get('transferencia_rut'),
                'Correo' => $parametros->get('transferencia_email'),
            ])->filter(),
            'monto' => AnioEscolar::activo()?->monto_cuota,
        ]);
    }
}
