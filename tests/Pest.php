<?php

use App\Enums\TipoDocumento;
use App\Models\Apoderado;
use App\Models\User;
use App\Services\Apoderados\DatosRegistro;
use App\Services\ConsentimientoService;
use App\Services\RegistroApoderadoService;
use App\Services\Rut;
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

/** RUT ficticio válido (módulo 11), distinto en cada llamada. */
function rutFicticio(): string
{
    static $usados = [];

    do {
        $cuerpo = random_int(30_000_000, 39_999_999);
    } while (isset($usados[$cuerpo]));

    $usados[$cuerpo] = true;

    return Rut::conDigito($cuerpo);
}

/**
 * Crea una familia ficticia (registrada por un ejecutivo: apoderado activo,
 * sin cuenta) con sus hijos y la cuota del año activo.
 */
function crearFamilia(array $datos = [], array $hijos = ['Hijo Ficticio Uno']): Apoderado
{
    return app(RegistroApoderadoService::class)->registrar(
        new DatosRegistro(
            tipoDocumento: TipoDocumento::Rut,
            documento: $datos['documento'] ?? rutFicticio(),
            nombre: $datos['nombre'] ?? fake()->name(),
            email: $datos['email'] ?? fake()->unique()->safeEmail(),
            telefono: $datos['telefono'] ?? '+56911112222',
            hijos: array_map(fn ($n) => ['nombre' => $n, 'nivel_id' => null], $hijos),
        ),
        $datos['ejecutivo'] ?? User::factory()->ejecutivo()->create(),
    );
}

/** Usuario apoderado con cuenta vinculado a una familia nueva. */
function apoderadoConCuenta(array $hijos = ['Hijo Ficticio Uno']): User
{
    $apoderado = crearFamilia(hijos: $hijos);
    $user = User::factory()->create(['email' => $apoderado->email, 'name' => $apoderado->nombre]);
    $apoderado->update(['user_id' => $user->id]);
    app(ConsentimientoService::class)->registrar($apoderado);

    return $user->fresh();
}

/** Carga los datos base (niveles, años, parámetros). */
function sembrarBase(): void
{
    test()->seed([NivelesSeeder::class, AniosEscolaresSeeder::class, ParametrosSeeder::class]);
}
