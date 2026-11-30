<?php

namespace Database\Seeders;

use App\Models\Parametro;
use App\Services\Parametros;
use Illuminate\Database\Seeder;

/**
 * Crea los parámetros con su valor por defecto si no existen. Idempotente.
 */
class ParametrosSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Parametros::DEFINICIONES as $clave => $definicion) {
            Parametro::query()->firstOrCreate(
                ['clave' => $clave],
                ['valor' => $definicion['defecto'] === '' ? null : (string) $definicion['defecto']],
            );
        }

        app(Parametros::class)->olvidarCache();
    }
}
