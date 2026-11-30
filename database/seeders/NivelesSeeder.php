<?php

namespace Database\Seeders;

use App\Models\Nivel;
use Illuminate\Database\Seeder;

/**
 * Seed fijo de niveles (§6.1). Idempotente.
 */
class NivelesSeeder extends Seeder
{
    public const NIVELES = [
        ['codigo' => 'PK', 'nombre' => 'Prekínder', 'orden' => 1],
        ['codigo' => 'K', 'nombre' => 'Kínder', 'orden' => 2],
        ['codigo' => '1', 'nombre' => '1° básico', 'orden' => 3],
        ['codigo' => '2', 'nombre' => '2° básico', 'orden' => 4],
        ['codigo' => '3', 'nombre' => '3° básico', 'orden' => 5],
        ['codigo' => '4', 'nombre' => '4° básico', 'orden' => 6],
        ['codigo' => '5', 'nombre' => '5° básico', 'orden' => 7],
        ['codigo' => '6', 'nombre' => '6° básico', 'orden' => 8],
        ['codigo' => '7', 'nombre' => '7° básico', 'orden' => 9],
        ['codigo' => '8', 'nombre' => '8° básico', 'orden' => 10],
        ['codigo' => '9', 'nombre' => '1° medio', 'orden' => 11],
        ['codigo' => '10', 'nombre' => '2° medio', 'orden' => 12],
        ['codigo' => '11', 'nombre' => '3° medio', 'orden' => 13],
        ['codigo' => '12', 'nombre' => '4° medio', 'orden' => 14],
    ];

    public function run(): void
    {
        foreach (self::NIVELES as $nivel) {
            Nivel::query()->updateOrCreate(['codigo' => $nivel['codigo']], $nivel);
        }
    }
}
