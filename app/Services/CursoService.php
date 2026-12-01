<?php

namespace App\Services;

use App\Models\AnioEscolar;
use App\Models\Curso;
use App\Models\Hijo;
use App\Models\Nivel;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cursos del año activo (nombres de fantasía) y asignación masiva de curso
 * a los hijos de un nivel (§10). La importación deja `curso_id` nulo
 * porque el colegio aún no define los cursos 2027 (§9.2).
 */
class CursoService
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function crear(AnioEscolar $anio, Nivel $nivel, string $nombre): Curso
    {
        $nombre = trim(preg_replace('/\s+/', ' ', $nombre) ?? '');

        if ($nombre === '') {
            throw new InvalidArgumentException('El curso necesita un nombre.');
        }

        return Curso::create(['anio_escolar_id' => $anio->id, 'nivel_id' => $nivel->id, 'nombre' => mb_substr($nombre, 0, 60)]);
    }

    /**
     * Asigna el curso a los hijos indicados que sean de su nivel (los demás
     * se ignoran). Una sola entrada de auditoría con la cantidad e ids.
     *
     * @param  list<int>  $hijoIds
     * @return int cantidad de hijos asignados
     */
    public function asignar(Curso $curso, array $hijoIds): int
    {
        return DB::transaction(function () use ($curso, $hijoIds) {
            $ids = Hijo::query()
                ->whereIn('id', array_map('intval', $hijoIds))
                ->where('nivel_id', $curso->nivel_id)
                ->whereHas('grupoFamiliar')
                ->pluck('id');

            if ($ids->isEmpty()) {
                return 0;
            }

            Hijo::query()->whereIn('id', $ids)->update(['curso_id' => $curso->id, 'updated_at' => now()]);

            $this->auditoria->registrar('asignar_curso', $curso, ['cantidad' => $ids->count(), 'hijo_ids' => $ids->all()]);

            return $ids->count();
        });
    }
}
