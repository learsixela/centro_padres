<?php

namespace App\Livewire\Admin;

use App\Models\AnioEscolar;
use App\Models\Parametro;
use App\Services\AnioEscolarService;
use App\Services\Parametros as ParametrosService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Parámetros')]
class Parametros extends Component
{
    /** @var array<string, string|int|null> */
    public array $valores = [];

    /** Edición de años: [id => ['monto_cuota' => int, 'abre_compra_libros' => bool]] */
    public array $anios = [];

    public ?int $nuevoAnio = null;

    public ?int $nuevoMonto = null;

    public function mount(ParametrosService $parametros): void
    {
        $this->authorize('viewAny', Parametro::class);

        foreach (array_keys(ParametrosService::DEFINICIONES) as $clave) {
            $this->valores[$clave] = $parametros->get($clave);
        }

        $this->cargarAnios();
    }

    public function guardarParametros(ParametrosService $parametros): void
    {
        $this->authorize('update', Parametro::class);

        $reglas = [];
        foreach (ParametrosService::DEFINICIONES as $clave => $def) {
            $reglas["valores.{$clave}"] = $def['tipo'] === 'entero'
                ? ['required', 'integer', 'min:1', 'max:100']
                : ['nullable', 'string', 'max:190'];
        }
        $reglas['valores.version_politica_vigente'] = ['required', 'string', 'max:20', 'regex:/^v\d+$/'];
        $reglas['valores.transferencia_email'] = ['nullable', 'email:rfc'];

        $this->validate($reglas, [], $this->atributos());

        foreach (array_keys(ParametrosService::DEFINICIONES) as $clave) {
            $nuevo = $this->valores[$clave];
            if ((string) $parametros->get($clave) !== (string) $nuevo) {
                $parametros->set($clave, $nuevo);
            }
        }

        session()->flash('status', 'Parámetros guardados.');
    }

    public function guardarAnio(int $id): void
    {
        $anio = AnioEscolar::findOrFail($id);
        $this->authorize('update', $anio);

        $this->validate([
            "anios.{$id}.monto_cuota" => ['required', 'integer', 'min:1', 'max:10000000'],
            "anios.{$id}.abre_compra_libros" => ['boolean'],
        ], [], [
            "anios.{$id}.monto_cuota" => 'monto de la cuota',
        ]);

        $anio->update([
            'monto_cuota' => (int) $this->anios[$id]['monto_cuota'],
            'abre_compra_libros' => (bool) $this->anios[$id]['abre_compra_libros'],
        ]);

        session()->flash('status', "Año {$anio->anio} actualizado.");
        $this->cargarAnios();
    }

    public function activarAnio(int $id, AnioEscolarService $servicio): void
    {
        $anio = AnioEscolar::findOrFail($id);
        $this->authorize('update', $anio);

        $servicio->activar($anio);

        session()->flash('status', "Año {$anio->anio} activado.");
        $this->cargarAnios();
    }

    public function crearAnio(): void
    {
        $this->authorize('create', AnioEscolar::class);

        $this->validate([
            'nuevoAnio' => ['required', 'integer', 'min:2020', 'max:2100', Rule::unique('anios_escolares', 'anio')],
            'nuevoMonto' => ['required', 'integer', 'min:1', 'max:10000000'],
        ], [], ['nuevoAnio' => 'año', 'nuevoMonto' => 'monto de la cuota']);

        AnioEscolar::create([
            'anio' => $this->nuevoAnio,
            'monto_cuota' => $this->nuevoMonto,
            'activo' => false,
            'abre_compra_libros' => false,
        ]);

        $this->reset('nuevoAnio', 'nuevoMonto');
        session()->flash('status', 'Año escolar creado.');
        $this->cargarAnios();
    }

    public function render()
    {
        return view('livewire.admin.parametros', [
            'listaAnios' => AnioEscolar::query()->orderByDesc('anio')->get(),
            'grupos' => collect(ParametrosService::DEFINICIONES)->groupBy('grupo', preserveKeys: true),
        ]);
    }

    private function cargarAnios(): void
    {
        $this->anios = AnioEscolar::query()->get()
            ->mapWithKeys(fn (AnioEscolar $a) => [$a->id => [
                'monto_cuota' => $a->monto_cuota,
                'abre_compra_libros' => $a->abre_compra_libros,
            ]])->all();
    }

    /** @return array<string, string> */
    private function atributos(): array
    {
        return collect(ParametrosService::DEFINICIONES)
            ->mapWithKeys(fn ($def, $clave) => ["valores.{$clave}" => mb_strtolower($def['etiqueta'])])
            ->all();
    }
}
