<?php

namespace App\Console\Commands;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CrearAdmin extends Command
{
    protected $signature = 'cpp:crear-admin
                            {--nombre= : Nombre del administrador}
                            {--email= : Correo electrónico}';

    protected $description = 'Crea un usuario administrador (la contraseña se pide de forma oculta).';

    public function handle(): int
    {
        $nombre = $this->option('nombre') ?: $this->ask('Nombre');
        $email = mb_strtolower(trim((string) ($this->option('email') ?: $this->ask('Correo electrónico'))));
        $password = (string) $this->secret('Contraseña (mínimo 12 caracteres)');
        $confirmacion = (string) $this->secret('Repite la contraseña');

        $validador = Validator::make(
            ['name' => $nombre, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmacion],
            [
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::min(12)],
            ],
        );

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = new User([
            'name' => $nombre,
            'email' => $email,
            'password' => $password,
            'rol' => Rol::Administrador,
            'activo' => true,
        ]);
        $user->email_verified_at = now();
        $user->save();

        $this->info("Administrador creado (id {$user->id}). Al ingresar se le pedirá configurar la verificación en dos pasos.");

        return self::SUCCESS;
    }
}
