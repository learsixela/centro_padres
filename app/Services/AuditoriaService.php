<?php

namespace App\Services;

use App\Models\Auditoria;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Único punto de escritura de la tabla `auditoria` (solo inserción).
 * Nunca pasar aquí valores de campos cifrados; los datos personales se
 * limitan a lo necesario para identificar el registro afectado.
 */
class AuditoriaService
{
    public function registrar(
        string $accion,
        Model|string|null $entidad = null,
        array $cambios = [],
        int|string|null $entidadId = null,
    ): Auditoria {
        if ($entidad instanceof Model) {
            $entidadId ??= $entidad->getKey();
            $entidad = class_basename($entidad);
        }

        // Claves no numéricas (p. ej. parámetros) se guardan dentro de los cambios.
        if ($entidadId !== null && ! is_numeric($entidadId)) {
            $cambios = ['clave' => $entidadId] + $cambios;
            $entidadId = null;
        }

        return Auditoria::create([
            'user_id' => Auth::id(),
            'accion' => $accion,
            'entidad' => $entidad,
            'entidad_id' => $entidadId,
            'cambios' => $cambios === [] ? null : $cambios,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }
}
