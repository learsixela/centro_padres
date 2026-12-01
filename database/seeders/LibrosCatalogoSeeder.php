<?php

namespace Database\Seeders;

use App\Enums\Asignatura;
use App\Models\AnioEscolar;
use App\Models\LibroCatalogo;
use App\Models\Nivel;
use Illuminate\Database\Seeder;

/**
 * Catálogo 2027 (§7, regla 6). Idempotente: no pisa precios ya editados.
 * PK y K: $23.070 cada asignatura; 1 a 10: $38.020; 11 (3° medio): solo
 * lenguaje $28.090; 12 (4° medio): no compra libros.
 */
class LibrosCatalogoSeeder extends Seeder
{
    public function run(): void
    {
        $anio = AnioEscolar::query()->where('anio', 2027)->first();

        if (! $anio) {
            return;
        }

        $precios = ['PK' => [23070, 23070], 'K' => [23070, 23070], '11' => [null, 28090]];
        foreach (range(1, 10) as $n) {
            $precios[(string) $n] = [38020, 38020];
        }

        foreach ($precios as $codigo => [$matematicas, $lenguaje]) {
            $nivel = Nivel::porCodigo((string) $codigo);

            foreach ([[Asignatura::Matematicas, $matematicas], [Asignatura::Lenguaje, $lenguaje]] as [$asignatura, $precio]) {
                if ($nivel && $precio !== null) {
                    LibroCatalogo::query()->firstOrCreate(
                        ['anio_escolar_id' => $anio->id, 'nivel_id' => $nivel->id, 'asignatura' => $asignatura],
                        ['precio' => $precio, 'activo' => true],
                    );
                }
            }
        }
    }
}
