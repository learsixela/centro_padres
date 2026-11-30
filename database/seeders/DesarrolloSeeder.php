<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Database\Seeder;

/**
 * Usuarios de prueba FICTICIOS para desarrollo. Nunca se ejecuta en producción.
 * Contraseña de todos: "password".
 */
class DesarrolloSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('DesarrolloSeeder no se ejecuta en producción.');

            return;
        }

        // Admin con 2FA ya configurado (secreto conocido, ver README) para probar el desafío.
        User::factory()->administrador()->conDosFactores()->create([
            'name' => 'Admin Demo',
            'email' => 'admin@demo.test',
        ]);

        // Admin sin 2FA: al entrar al panel se le obliga a configurarlo.
        User::factory()->administrador()->create([
            'name' => 'Admin Sin 2FA',
            'email' => 'admin2@demo.test',
        ]);

        User::factory()->ejecutivo()->conDosFactores()->create([
            'name' => 'Ejecutivo Demo',
            'email' => 'ejecutivo@demo.test',
        ]);

        User::factory()->create([
            'name' => 'Apoderado Demo',
            'email' => 'apoderado@demo.test',
        ]);

        $this->command?->info('Usuarios demo creados (contraseña "password"). Secreto TOTP demo: '.UserFactory::SECRETO_2FA);
    }
}
