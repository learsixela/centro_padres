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

        if (app()->environment('local')) {
            $this->call(DesarrolloSeeder::class);
        }
    }
}
