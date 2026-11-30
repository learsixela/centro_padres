<?php

use Database\Factories\UserFactory;
use Database\Seeders\AniosEscolaresSeeder;
use Database\Seeders\NivelesSeeder;
use Database\Seeders\ParametrosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
| Helpers. Todos los datos de prueba son ficticios.
*/

/** Código TOTP vigente para el secreto ficticio de UserFactory::conDosFactores(). */
function codigoTotp(string $secreto = UserFactory::SECRETO_2FA): string
{
    return app(Google2FA::class)->getCurrentOtp($secreto);
}

/** Carga los datos base (niveles, años, parámetros). */
function sembrarBase(): void
{
    test()->seed([NivelesSeeder::class, AniosEscolaresSeeder::class, ParametrosSeeder::class]);
}
