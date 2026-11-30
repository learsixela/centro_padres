<?php

namespace Database\Seeders;

use App\Models\AnioEscolar;
use Illuminate\Database\Seeder;

/**
 * 2026 (año de origen de la importación) y 2027 (año activo, $12.000).
 * Idempotente: no pisa valores ya editados por un administrador.
 */
class AniosEscolaresSeeder extends Seeder
{
    public function run(): void
    {
        AnioEscolar::query()->firstOrCreate(
            ['anio' => 2026],
            ['monto_cuota' => 12000, 'activo' => false, 'abre_compra_libros' => false],
        );

        AnioEscolar::query()->firstOrCreate(
            ['anio' => 2027],
            ['monto_cuota' => 12000, 'activo' => ! AnioEscolar::query()->where('activo', true)->exists(), 'abre_compra_libros' => false],
        );
    }
}
