<?php

namespace App\Livewire\Publico;

use App\Enums\TipoDocumento;
use App\Enums\TipoSolicitud;
use App\Models\Apoderado;
use App\Rules\DocumentoValido;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use App\Services\DocumentoHasher;
use App\Services\RegistroApoderadoService;
use App\Services\SolicitudCorreccionService;
use App\Support\Reglas;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Formulario público "Solicitar corrección". Si viene desde la detección
 * de duplicados usa el contexto guardado en la sesión; si no, busca por
 * documento/correo. La respuesta es siempre la misma: no revela si hubo
 * coincidencia.
 */
#[Layout('layouts.guest')]
#[Title('Solicitar corrección')]
class SolicitarCorreccion extends Component
{
    public string $nombre = '';

    public string $email = '';

    public string $tipo = 'correccion_datos';

    public string $tipo_documento = 'rut';

    public string $documento = '';

    public string $motivo = '';

    public bool $conContexto = false;

    public bool $enviada = false;

    public function mount(): void
    {
        $contexto = $this->contexto();

        if ($contexto) {
            $this->conContexto = true;
            $this->nombre = $contexto['nombre'];
            $this->email = $contexto['email'];
        }
    }

    public function enviar(SolicitudCorreccionService $solicitudes, RegistroApoderadoService $registro, DocumentoHasher $hasher): void
    {
        $clave = 'solicitar-correccion|'.request()->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $this->addError('motivo', 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.');

            return;
        }

        $contexto = $this->contexto();
        $tipoDocumento = TipoDocumento::tryFrom($this->tipo_documento);
        $this->email = trim($this->email);

        $this->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', Reglas::emailFormulario(), 'max:190'],
            'tipo' => ['required', Rule::enum(TipoSolicitud::class)],
            'motivo' => ['required', 'string', 'min:10', 'max:2000'],
            'tipo_documento' => [$contexto ? 'nullable' : 'required', Rule::enum(TipoDocumento::class)],
            'documento' => [$contexto ? 'nullable' : 'required', 'string', 'max:30', new DocumentoValido($tipoDocumento)],
        ], [], ['tipo_documento' => 'tipo de documento']);

        RateLimiter::hit($clave, 60);

        if ($contexto) {
            $registrado = $contexto['apoderado_id'] ? Apoderado::withTrashed()->find($contexto['apoderado_id']) : null;
            $propuestos = $contexto['propuestos'];
        } else {
            $registrado = null;
            $normalizado = $hasher->normalizar($tipoDocumento, $this->documento);

            try {
                $registro->verificarNoRegistrado($tipoDocumento, $normalizado, $this->email);
            } catch (ApoderadoYaRegistrado $e) {
                $registrado = $e->existente;
            }

            $propuestos = [
                'nombre' => trim($this->nombre),
                'email' => mb_strtolower(trim($this->email)),
                'tipo_documento' => $tipoDocumento->value,
                'documento' => $normalizado,
            ];
        }

        $solicitudes->crear(
            $registrado,
            trim($this->nombre),
            $this->email,
            $propuestos,
            trim($this->motivo),
            TipoSolicitud::from($this->tipo),
        );

        Session::forget('correccion');
        $this->reset('motivo', 'documento');
        $this->enviada = true;
    }

    /** @return array{apoderado_id: ?int, nombre: string, email: string, propuestos: array}|null */
    private function contexto(): ?array
    {
        $contexto = Session::get('correccion');

        if (! is_array($contexto) || ($contexto['expira'] ?? 0) < now()->getTimestamp()) {
            return null;
        }

        return $contexto;
    }

    public function render()
    {
        return view('livewire.publico.solicitar-correccion', [
            'tipos' => TipoSolicitud::cases(),
            'tiposDocumento' => TipoDocumento::cases(),
        ]);
    }
}
