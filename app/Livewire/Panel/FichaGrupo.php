<?php

namespace App\Livewire\Panel;

use App\Enums\TipoDocumento;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Curso;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\Nivel;
use App\Rules\DocumentoValido;
use App\Rules\TelefonoChileno;
use App\Services\ActivacionService;
use App\Services\Apoderados\ApoderadoYaRegistrado;
use App\Services\RegistroApoderadoService;
use App\Services\UnionGrupoService;
use App\Support\Formato;
use App\Support\Reglas;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ficha de grupo familiar para ejecutivos y administradores (§10).
 * Registro de pagos y devoluciones se agregan en la fase 4.
 */
#[Layout('layouts.app')]
class FichaGrupo extends Component
{
    #[Locked]
    public int $grupoId;

    public string $notas = '';

    /** Edición de hijo */
    public ?int $hijoEditando = null;

    public array $hijo = ['nombre' => '', 'nivel_id' => '', 'curso_id' => ''];

    public string $nuevoHijoNombre = '';

    public string $nuevoHijoNivel = '';

    /** Edición de apoderado */
    public ?int $apoderadoEditando = null;

    public array $apoderado = ['nombre' => '', 'email' => '', 'telefono' => '', 'tipo_documento' => 'rut', 'documento' => ''];

    /** Acción que requiere motivo: ['tipo' => grupo|hijo|apoderado|restaurar|unir, 'id' => int] */
    public ?array $pendiente = null;

    public string $motivo = '';

    public string $codigoOrigen = '';

    public function mount(int $grupo): void
    {
        $modelo = GrupoFamiliar::withTrashed()->findOrFail($grupo);
        $this->authorize('view', $modelo);

        $this->grupoId = $modelo->id;
        $this->notas = (string) $modelo->notas;
    }

    private function grupo(): GrupoFamiliar
    {
        return GrupoFamiliar::withTrashed()->findOrFail($this->grupoId);
    }

    private function hijoDelGrupo(int $id): Hijo
    {
        return Hijo::query()->where('grupo_familiar_id', $this->grupoId)->findOrFail($id);
    }

    private function apoderadoDelGrupo(int $id): Apoderado
    {
        $apoderado = $this->grupo()->apoderadosVigentes()->findOrFail($id);

        return $apoderado;
    }

    // --- Grupo ---------------------------------------------------------

    public function guardarNotas(): void
    {
        $grupo = $this->grupo();
        $this->authorize('update', $grupo);
        $this->validate(['notas' => ['nullable', 'string', 'max:5000']]);

        $grupo->update(['notas' => $this->notas]);
        session()->flash('status', 'Notas guardadas.');
    }

    public function resolverRevision(): void
    {
        $grupo = $this->grupo();
        $this->authorize('update', $grupo);

        $grupo->update(['revision_pendiente' => false]);
        session()->flash('status', 'Revisión marcada como resuelta.');
    }

    // --- Hijos ---------------------------------------------------------

    public function editarHijo(int $id): void
    {
        $hijo = $this->hijoDelGrupo($id);
        $this->authorize('update', $hijo);

        $this->hijoEditando = $hijo->id;
        $this->hijo = ['nombre' => $hijo->nombre, 'nivel_id' => (string) $hijo->nivel_id, 'curso_id' => (string) $hijo->curso_id];
    }

    public function guardarHijo(): void
    {
        $hijo = $this->hijoDelGrupo($this->hijoEditando);
        $this->authorize('update', $hijo);

        $this->validate([
            'hijo.nombre' => ['required', 'string', 'max:150'],
            'hijo.nivel_id' => ['nullable', 'integer', 'exists:niveles,id'],
            'hijo.curso_id' => ['nullable', 'integer', Rule::exists('cursos', 'id')->where('nivel_id', $this->hijo['nivel_id'] ?: 0)],
        ], [], ['hijo.nombre' => 'nombre', 'hijo.nivel_id' => 'nivel', 'hijo.curso_id' => 'curso']);

        $hijo->update([
            'nombre' => trim($this->hijo['nombre']),
            'nivel_id' => $this->hijo['nivel_id'] !== '' ? (int) $this->hijo['nivel_id'] : null,
            'curso_id' => $this->hijo['curso_id'] !== '' ? (int) $this->hijo['curso_id'] : null,
        ]);

        $this->hijoEditando = null;
        session()->flash('status', 'Hijo actualizado.');
    }

    public function agregarHijo(RegistroApoderadoService $registro): void
    {
        $grupo = $this->grupo();
        $this->authorize('agregarHijo', $grupo);

        $this->validate([
            'nuevoHijoNombre' => ['required', 'string', 'max:150'],
            'nuevoHijoNivel' => ['nullable', 'integer', 'exists:niveles,id'],
        ], [], ['nuevoHijoNombre' => 'nombre', 'nuevoHijoNivel' => 'nivel']);

        $registro->crearHijo(
            $grupo,
            $grupo->apoderadosVigentes()->get(),
            trim($this->nuevoHijoNombre),
            $this->nuevoHijoNivel !== '' ? (int) $this->nuevoHijoNivel : null,
        );

        $this->reset('nuevoHijoNombre', 'nuevoHijoNivel');
        session()->flash('status', 'Hijo agregado.');
    }

    // --- Apoderados ----------------------------------------------------

    public function editarApoderado(int $id): void
    {
        $apoderado = $this->apoderadoDelGrupo($id);
        $this->authorize('update', $apoderado);

        $this->apoderadoEditando = $apoderado->id;
        $this->apoderado = [
            'nombre' => $apoderado->nombre,
            'email' => (string) $apoderado->email,
            'telefono' => (string) $apoderado->telefono_cifrado,
            'tipo_documento' => $apoderado->tipo_documento->value,
            'documento' => '',
        ];
    }

    public function guardarApoderado(RegistroApoderadoService $registro): void
    {
        $apoderado = $this->apoderadoDelGrupo($this->apoderadoEditando);
        $this->authorize('update', $apoderado);

        $this->validate([
            'apoderado.nombre' => ['required', 'string', 'max:150'],
            'apoderado.email' => ['nullable', Reglas::emailFormulario(), 'max:190'],
            'apoderado.telefono' => ['nullable', 'string', 'max:30', new TelefonoChileno],
            'apoderado.tipo_documento' => ['required', Rule::enum(TipoDocumento::class)],
            'apoderado.documento' => ['nullable', 'string', 'max:30', new DocumentoValido(TipoDocumento::tryFrom($this->apoderado['tipo_documento']))],
        ], [], [
            'apoderado.nombre' => 'nombre', 'apoderado.email' => 'correo', 'apoderado.telefono' => 'teléfono', 'apoderado.documento' => 'documento',
        ]);

        try {
            $registro->actualizarDatos($apoderado, $this->apoderado);
        } catch (ApoderadoYaRegistrado) {
            $this->addError('apoderado.documento', 'Ese documento ya está registrado en otro apoderado.');

            return;
        } catch (InvalidArgumentException $e) {
            $this->addError('apoderado.email', $e->getMessage());

            return;
        }

        $this->apoderadoEditando = null;
        session()->flash('status', 'Apoderado actualizado.');
    }

    public function validarApoderado(int $id, RegistroApoderadoService $registro): void
    {
        $apoderado = $this->apoderadoDelGrupo($id);
        $this->authorize('validar', $apoderado);

        $registro->validar($apoderado);
        session()->flash('status', 'Apoderado validado.');
    }

    public function enviarActivacion(int $id, ActivacionService $activacion): void
    {
        $apoderado = $this->apoderadoDelGrupo($id);
        $this->authorize('enviarActivacion', $apoderado);

        try {
            $activacion->enviar($apoderado, auth()->user());
        } catch (InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        session()->flash('status', 'Enlace de activación enviado (vence en '.ActivacionService::HORAS_VIGENCIA.' horas).');
    }

    // --- Acciones con motivo -------------------------------------------

    public function pedirMotivo(string $tipo, ?int $id = null): void
    {
        abort_unless(in_array($tipo, ['grupo', 'hijo', 'apoderado', 'restaurar', 'unir'], true), 400);

        $this->pendiente = ['tipo' => $tipo, 'id' => $id];
        $this->reset('motivo');
        $this->resetErrorBag();
    }

    public function cancelar(): void
    {
        $this->reset('pendiente', 'motivo', 'codigoOrigen', 'hijoEditando', 'apoderadoEditando');
    }

    public function confirmar(UnionGrupoService $union): void
    {
        $this->validate(['motivo' => ['required', 'string', 'min:5', 'max:500']]);

        $grupo = $this->grupo();
        $tipo = $this->pendiente['tipo'] ?? null;
        $id = $this->pendiente['id'] ?? null;

        switch ($tipo) {
            case 'hijo':
                $hijo = $this->hijoDelGrupo($id);
                $this->authorize('delete', $hijo);
                $hijo->eliminarConMotivo($this->motivo);
                session()->flash('status', 'Hijo eliminado (queda en la papelera).');
                break;

            case 'apoderado':
                $apoderado = $this->apoderadoDelGrupo($id);
                $this->authorize('delete', $apoderado);
                DB::transaction(function () use ($apoderado) {
                    $apoderado->user?->update(['activo' => false]);
                    $apoderado->eliminarConMotivo($this->motivo);
                });
                session()->flash('status', 'Apoderado eliminado (queda en la papelera) y su cuenta desactivada.');
                break;

            case 'grupo':
                $this->authorize('delete', $grupo);
                $grupo->eliminarConMotivo($this->motivo);
                session()->flash('status', "Grupo {$grupo->codigo} eliminado (queda en la papelera).");
                break;

            case 'restaurar':
                $this->authorize('restore', $grupo);
                $grupo->restaurarConMotivo($this->motivo);
                session()->flash('status', "Grupo {$grupo->codigo} restaurado.");
                break;

            case 'unir':
                $this->authorize('unir', $grupo);
                $this->validate(['codigoOrigen' => ['required', 'string']], [], ['codigoOrigen' => 'código del grupo a unir']);

                $origen = GrupoFamiliar::query()->where('codigo', strtoupper(trim($this->codigoOrigen)))->first();

                if (! $origen) {
                    $this->addError('codigoOrigen', 'No existe un grupo vigente con ese código.');

                    return;
                }

                try {
                    $resultado = $union->unir($grupo, $origen, $this->motivo);
                } catch (InvalidArgumentException $e) {
                    $this->addError('codigoOrigen', $e->getMessage());

                    return;
                }

                $mensaje = "Grupo {$origen->codigo} unido: {$resultado['hijos_movidos']} hijo(s) traspasados.";
                if ($resultado['exceso'] > 0) {
                    $mensaje .= ' Hay un exceso pagado de '.Formato::pesos($resultado['exceso']).': registra la devolución.';
                }
                session()->flash('status', $mensaje);
                break;

            default:
                abort(400);
        }

        $this->reset('pendiente', 'motivo', 'codigoOrigen');
    }

    public function render()
    {
        $grupo = $this->grupo();
        $anio = AnioEscolar::activo();

        $hijos = $grupo->hijos()->with(['nivel', 'curso'])->orderBy('nombre')->get();
        $apoderados = $grupo->apoderadosVigentes()->with('user:id,activo,email')->orderBy('nombre')->get();

        return view('livewire.panel.ficha-grupo', [
            'grupo' => $grupo,
            'hijos' => $hijos,
            'apoderados' => $apoderados,
            'cuota' => $anio ? $grupo->cuotaDe($anio) : null,
            'anio' => $anio,
            'niveles' => Nivel::query()->orderBy('orden')->get(['id', 'nombre']),
            'cursos' => $this->hijoEditando && $this->hijo['nivel_id'] !== '' && $anio
                ? Curso::query()->where('anio_escolar_id', $anio->id)->where('nivel_id', $this->hijo['nivel_id'])->orderBy('nombre')->get(['id', 'nombre'])
                : collect(),
        ])->title('Grupo '.$grupo->codigo);
    }
}
