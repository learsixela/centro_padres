<?php

namespace App\Livewire\Panel;

use App\Enums\TipoDocumento;
use App\Models\GrupoFamiliar;
use App\Models\Nivel;
use App\Rules\DocumentoValido;
use App\Rules\TelefonoChileno;
use App\Services\ActivacionService;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use App\Services\Apoderados\DatosRegistro;
use App\Services\RegistroApoderadoService;
use App\Services\Telefono;
use App\Support\Reglas;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Un ejecutivo registra una familia en nombre del apoderado (§5). El
 * apoderado queda `activo` sin cuenta; puede enviarse el enlace de activación.
 */
#[Layout('layouts.app')]
#[Title('Registrar familia')]
class RegistrarFamilia extends Component
{
    public string $tipo_documento = 'rut';

    public string $documento = '';

    public string $nombre = '';

    public string $email = '';

    public string $telefono = '';

    public array $hijos = [['nombre' => '', 'nivel_id' => '']];

    public bool $enviarActivacion = true;

    public function mount(): void
    {
        Gate::authorize('create', GrupoFamiliar::class);
    }

    public function agregarHijo(): void
    {
        if (count($this->hijos) < 10) {
            $this->hijos[] = ['nombre' => '', 'nivel_id' => ''];
        }
    }

    public function quitarHijo(int $i): void
    {
        if (count($this->hijos) > 1) {
            unset($this->hijos[$i]);
            $this->hijos = array_values($this->hijos);
        }
    }

    public function registrar(RegistroApoderadoService $registro, ActivacionService $activacion): void
    {
        Gate::authorize('create', GrupoFamiliar::class);
        $tipo = TipoDocumento::tryFrom($this->tipo_documento);

        $this->validate([
            'tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'documento' => ['required', 'string', 'max:30', new DocumentoValido($tipo)],
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', Reglas::emailFormulario(), 'max:190'],
            'telefono' => ['nullable', 'string', 'max:30', new TelefonoChileno],
            'hijos' => ['required', 'array', 'min:1', 'max:10'],
            'hijos.*.nombre' => ['required', 'string', 'max:150'],
            'hijos.*.nivel_id' => ['nullable', 'integer', 'exists:niveles,id'],
        ], [], ['hijos.*.nombre' => 'nombre del hijo', 'tipo_documento' => 'tipo de documento']);

        try {
            $apoderado = $registro->registrar(new DatosRegistro(
                tipoDocumento: $tipo,
                documento: $this->documento,
                nombre: trim($this->nombre),
                email: $this->email,
                telefono: $this->telefono !== '' ? Telefono::normalizar($this->telefono) : null,
                hijos: array_map(fn ($h) => ['nombre' => trim($h['nombre']), 'nivel_id' => $h['nivel_id'] !== '' ? (int) $h['nivel_id'] : null], $this->hijos),
            ), auth()->user());
        } catch (ApoderadoYaRegistrado $e) {
            // El personal sí puede ir al registro existente.
            $grupos = $e->existente?->gruposIds() ?? collect();
            $this->addError('documento', 'Este documento o correo ya está registrado'.($grupos->isNotEmpty() ? ' (búscalo en el buscador por documento).' : '.'));

            return;
        }

        if ($this->enviarActivacion) {
            $activacion->enviar($apoderado, auth()->user());
        }

        $grupoId = $apoderado->gruposIds()->first();
        session()->flash('status', 'Familia registrada.'.($this->enviarActivacion ? ' Se envió el enlace de activación.' : ''));

        $this->redirectRoute('panel.grupo', ['grupo' => $grupoId], navigate: true);
    }

    public function render()
    {
        return view('livewire.panel.registrar-familia', [
            'niveles' => Nivel::query()->orderBy('orden')->get(['id', 'nombre']),
            'tipos' => TipoDocumento::cases(),
        ]);
    }
}
