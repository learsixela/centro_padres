<?php

namespace App\Livewire\Publico;

use App\Enums\TipoDocumento;
use App\Models\Nivel;
use App\Rules\DocumentoValido;
use App\Rules\TelefonoChileno;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use App\Services\Apoderados\DatosRegistro;
use App\Services\RegistroApoderadoService;
use App\Services\Telefono;
use App\Support\Reglas;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Autorregistro de apoderados (regla 11): queda `pendiente_validacion`.
 * Si el documento o el correo ya existen no se revela nada (regla 7/8).
 */
#[Layout('layouts.guest')]
#[Title('Registro de apoderado')]
class Registro extends Component
{
    public const MAX_INTENTOS = 5;

    public string $tipo_documento = 'rut';

    public string $documento = '';

    public string $nombre = '';

    public string $email = '';

    public string $telefono = '';

    public string $password = '';

    public string $password_confirmation = '';

    /** @var list<array{nombre: string, nivel_id: ?string}> */
    public array $hijos = [['nombre' => '', 'nivel_id' => '']];

    public bool $acepta_politica = false;

    public bool $duplicado = false;

    public function agregarHijo(): void
    {
        if (count($this->hijos) < 10) {
            $this->hijos[] = ['nombre' => '', 'nivel_id' => ''];
        }
    }

    public function quitarHijo(int $indice): void
    {
        if (count($this->hijos) > 1) {
            unset($this->hijos[$indice]);
            $this->hijos = array_values($this->hijos);
        }
    }

    public function registrar(RegistroApoderadoService $servicio): void
    {
        $clave = 'registro|'.request()->ip();

        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            $this->addError('documento', 'Demasiados intentos. Espera '.RateLimiter::availableIn($clave).' segundos.');

            return;
        }

        $tipo = TipoDocumento::tryFrom($this->tipo_documento);
        $this->email = trim($this->email);

        $this->validate([
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => ['required', 'string', 'max:30', new DocumentoValido($tipo)],
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', Reglas::emailFormulario(), 'max:190'],
            'telefono' => ['nullable', 'string', 'max:30', new TelefonoChileno],
            'password' => ['required', 'confirmed', Password::min(10)],
            'hijos' => ['required', 'array', 'min:1', 'max:10'],
            'hijos.*.nombre' => ['required', 'string', 'max:150'],
            'hijos.*.nivel_id' => ['nullable', 'integer', 'exists:niveles,id'],
            'acepta_politica' => ['accepted'],
        ], [
            'acepta_politica.accepted' => 'Debes aceptar la política de privacidad.',
        ], [
            'tipo_documento' => 'tipo de documento',
            'hijos.*.nombre' => 'nombre del hijo',
            'hijos.*.nivel_id' => 'nivel',
        ]);

        // La búsqueda de duplicados cuenta para el rate limit (evita enumeración).
        RateLimiter::hit($clave, 60);

        $datos = new DatosRegistro(
            tipoDocumento: $tipo,
            documento: $this->documento,
            nombre: trim($this->nombre),
            email: $this->email,
            telefono: $this->telefono !== '' ? Telefono::normalizar($this->telefono) : null,
            hijos: array_map(fn ($h) => ['nombre' => trim($h['nombre']), 'nivel_id' => $h['nivel_id'] !== '' ? (int) $h['nivel_id'] : null], $this->hijos),
            password: $this->password,
        );

        try {
            $apoderado = $servicio->registrar($datos);
        } catch (ApoderadoYaRegistrado $e) {
            $this->guardarContextoCorreccion($e, $datos);
            $this->duplicado = true;
            $this->reset('password', 'password_confirmation');

            return;
        }

        Auth::login($apoderado->user);
        Session::regenerate();

        $this->redirectRoute('verification.notice', navigate: true);
    }

    /**
     * Guarda en la sesión (cifrada, solo servidor) a quién va dirigida la
     * solicitud de corrección. Nunca se envía al navegador.
     */
    private function guardarContextoCorreccion(ApoderadoYaRegistrado $e, DatosRegistro $datos): void
    {
        Session::put('correccion', [
            'apoderado_id' => $e->existente?->id,
            'nombre' => $datos->nombre,
            'email' => mb_strtolower(trim($datos->email)),
            'propuestos' => [
                'nombre' => $datos->nombre,
                'email' => mb_strtolower(trim($datos->email)),
                'telefono' => $datos->telefono,
                'tipo_documento' => $datos->tipoDocumento->value,
                'documento' => $datos->documento,
            ],
            'expira' => now()->addMinutes(30)->getTimestamp(),
        ]);
    }

    public function render()
    {
        return view('livewire.publico.registro', [
            'niveles' => Nivel::query()->orderBy('orden')->get(['id', 'nombre']),
            'tipos' => TipoDocumento::cases(),
        ]);
    }
}
