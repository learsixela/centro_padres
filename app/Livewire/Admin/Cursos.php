<?php

namespace App\Livewire\Admin;

use App\Models\AnioEscolar;
use App\Models\Curso;
use App\Models\Hijo;
use App\Models\Nivel;
use App\Services\CursoService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Cursos del año activo y asignación masiva de curso por nivel (§10, administrador). */
#[Layout('layouts.app')]
#[Title('Cursos')]
class Cursos extends Component
{
    public ?int $nivelId = null;

    public string $nuevoCurso = '';

    public ?int $cursoId = null;

    /** @var list<int> */
    public array $seleccionados = [];

    public function mount(): void
    {
        Gate::authorize('viewAny', Curso::class);
    }

    public function updatedNivelId(): void
    {
        $this->reset('cursoId', 'nuevoCurso');
        $this->resetErrorBag();
        // Por defecto, los hijos del nivel que aún no tienen curso.
        $this->seleccionados = $this->hijosDelNivel()->whereNull('curso_id')->pluck('id')->all();
    }

    private function hijosDelNivel()
    {
        return Hijo::query()->where('nivel_id', $this->nivelId)->whereHas('grupoFamiliar')->orderBy('nombre');
    }

    public function crearCurso(CursoService $cursos): void
    {
        $this->resetErrorBag();
        $this->authorize('create', Curso::class);
        $anio = AnioEscolar::activo() ?? abort(409, 'No hay año activo.');
        $nivel = Nivel::query()->findOrFail($this->nivelId);

        $this->nuevoCurso = trim($this->nuevoCurso);
        $this->validate([
            'nuevoCurso' => ['required', 'string', 'max:60', Rule::unique('cursos', 'nombre')
                ->where('anio_escolar_id', $anio->id)->where('nivel_id', $nivel->id)],
        ], ['nuevoCurso.unique' => 'Ese curso ya existe en el nivel.'], ['nuevoCurso' => 'nombre del curso']);

        $curso = $cursos->crear($anio, $nivel, $this->nuevoCurso);

        $this->reset('nuevoCurso');
        $this->cursoId = $curso->id;
        session()->flash('status', "Curso {$curso->nombre} creado.");
    }

    public function asignar(CursoService $cursos): void
    {
        $this->resetErrorBag();
        $curso = Curso::query()
            ->where('anio_escolar_id', AnioEscolar::activo()?->id)
            ->where('nivel_id', $this->nivelId)
            ->whereKey($this->cursoId)
            ->first();

        if (! $curso) {
            $this->addError('cursoId', 'Elige un curso del nivel.');

            return;
        }

        $this->authorize('update', $curso);

        $cantidad = $cursos->asignar($curso, $this->seleccionados);
        session()->flash('status', "Se asignó {$curso->nombre} a {$cantidad} alumno(s).");
    }

    public function render()
    {
        $anio = AnioEscolar::activo();

        return view('livewire.admin.cursos', [
            'anio' => $anio,
            'niveles' => Nivel::query()->orderBy('orden')->get(),
            'cursos' => $this->nivelId
                ? Curso::query()->where('anio_escolar_id', $anio?->id)->where('nivel_id', $this->nivelId)->withCount(['hijos'])->orderBy('nombre')->get()
                : collect(),
            'hijos' => $this->nivelId ? $this->hijosDelNivel()->with('curso:id,nombre')->get(['id', 'nombre', 'curso_id']) : collect(),
        ]);
    }
}
