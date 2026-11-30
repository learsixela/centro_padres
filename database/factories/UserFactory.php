<?php

namespace Database\Factories;

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Datos ficticios únicamente.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /** Secreto TOTP ficticio usado en tests y en el seeder de desarrollo (base32). */
    public const SECRETO_2FA = 'JBSWY3DPEHPK3PXP';

    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'rol' => Rol::Apoderado,
            'activo' => true,
        ];
    }

    public function administrador(): static
    {
        return $this->state(fn () => ['rol' => Rol::Administrador]);
    }

    public function ejecutivo(): static
    {
        return $this->state(fn () => ['rol' => Rol::Ejecutivo]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['activo' => false]);
    }

    /** 2FA confirmado con un secreto TOTP conocido. */
    public function conDosFactores(string $secreto = self::SECRETO_2FA): static
    {
        return $this->state(fn () => [
            'two_factor_secret' => encrypt($secreto),
            'two_factor_recovery_codes' => encrypt(json_encode(['codigo-uno-11111', 'codigo-dos-22222'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
