<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos base (seguros en producción) + datos ficticios solo en local.
     */
    public function run(): void
    {
        $this->call([
            NivelesSeeder::class,
            AniosEscolaresSeeder::class,
            ParametrosSeeder::class,
            LibrosCatalogoSeeder::class,
        ]);

        // Datos ficticios solo en local y si CPP_DATOS_DEMO no está en false.
        if (app()->environment('local') && config('cpp.datos_demo')) {
            $this->call(DesarrolloSeeder::class);
        }
    }
}
