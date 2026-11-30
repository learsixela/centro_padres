<?php

namespace App\Services;

use App\Enums\EstadoCuota;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;

class CuotaService
{
    /**
     * Regla 1: al crear un grupo para un año se crea su cuota con el monto
     * del año. Idempotente: nunca crea una segunda cuota (índice único).
     */
    public function crearParaGrupo(GrupoFamiliar $grupo, AnioEscolar $anio): Cuota
    {
        return Cuota::query()->firstOrCreate(
            ['grupo_familiar_id' => $grupo->id, 'anio_escolar_id' => $anio->id],
            ['monto' => $anio->monto_cuota, 'estado' => EstadoCuota::Pendiente],
        );
    }
}
