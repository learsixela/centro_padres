<?php

use App\Enums\EstadoApoderado;
use App\Livewire\Admin\Activaciones;
use App\Livewire\Publico\ActivarCuenta;
use App\Mail\ActivacionCuenta;
use App\Models\Apoderado;
use App\Models\Consentimiento;
use App\Models\TokenActivacion;
use App\Models\User;
use App\Services\ActivacionService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
});

/** Apoderado importado (sin documento ni cuenta) y su token en claro. */
function importadoConToken(?string $email = 'importado@example.com'): array
{
    $apoderado = crearFamilia(['email' => $email]);
    $apoderado->update(['estado' => EstadoApoderado::Importado, 'documento_cifrado' => null, 'documento_hash' => null]);

    app(ActivacionService::class)->enviar($apoderado);

    $token = null;
    Mail::assertQueued(ActivacionCuenta::class, function ($m) use (&$token) {
        $token = basename(parse_url($m->url, PHP_URL_PATH));

        return true;
    });

    return [$apoderado->fresh(), $token];
}

test('se guarda solo el hash del token, que vence en 72 horas', function () {
    [$apoderado, $token] = importadoConToken();

    $registro = TokenActivacion::sole();
    expect($registro->token_hash)->toBe(hash('sha256', $token))
        ->and($registro->token_hash)->not->toBe($token)
        ->and($registro->expira_at->diffInHours(now(), true))->toBeGreaterThan(71.9);
});

test('la activación crea la cuenta verificada, guarda el RUT cifrado y registra el consentimiento', function () {
    [$apoderado, $token] = importadoConToken();
    $rut = rutFicticio();

    Livewire::test(ActivarCuenta::class, ['token' => $token])
        ->assertSet('valido', true)
        ->set('documento', $rut)
        ->set('password', 'clave-segura-123')
        ->set('password_confirmation', 'clave-segura-123')
        ->set('acepta_politica', true)
        ->call('activar')
        ->assertHasNoErrors()
        ->assertRedirect(route('inicio'));

    $apoderado->refresh();
    expect($apoderado->user)->not->toBeNull()
        ->and($apoderado->user->hasVerifiedEmail())->toBeTrue()
        ->and($apoderado->estado)->toBe(EstadoApoderado::Activo)
        ->and($apoderado->documento_cifrado)->toBe($rut)
        ->and(DB::table('apoderados')->where('id', $apoderado->id)->value('documento_cifrado'))->not->toContain($rut)
        ->and(Consentimiento::where('apoderado_id', $apoderado->id)->exists())->toBeTrue();

    $this->assertAuthenticatedAs($apoderado->user);
});

test('el enlace es de un solo uso', function () {
    [, $token] = importadoConToken();

    Livewire::test(ActivarCuenta::class, ['token' => $token])
        ->set('documento', rutFicticio())->set('password', 'clave-segura-123')->set('password_confirmation', 'clave-segura-123')
        ->set('acepta_politica', true)->call('activar')->assertHasNoErrors();

    auth()->logout();

    Livewire::test(ActivarCuenta::class, ['token' => $token])->assertSet('valido', false)->assertSee('no es válido');
});

test('el enlace vence a las 72 horas', function () {
    [, $token] = importadoConToken();

    $this->travel(73)->hours();

    Livewire::test(ActivarCuenta::class, ['token' => $token])->assertSet('valido', false);
});

test('reenviar invalida el enlace anterior', function () {
    [$apoderado, $token] = importadoConToken();

    app(ActivacionService::class)->enviar($apoderado);

    Livewire::test(ActivarCuenta::class, ['token' => $token])->assertSet('valido', false);
});

test('el RUT es obligatorio y válido para activar', function () {
    [, $token] = importadoConToken();

    Livewire::test(ActivarCuenta::class, ['token' => $token])
        ->set('documento', '11.111.111-2')->set('password', 'clave-segura-123')->set('password_confirmation', 'clave-segura-123')
        ->set('acepta_politica', true)->call('activar')
        ->assertHasErrors('documento');

    expect(User::where('rol', 'apoderado')->count())->toBe(0);
});

test('si el RUT ya pertenece a otro apoderado no se revela nada y se ofrece corrección', function () {
    $rut = rutFicticio();
    crearFamilia(['documento' => $rut, 'nombre' => 'Dueño Secreto Del Rut']);
    [, $token] = importadoConToken();

    Livewire::test(ActivarCuenta::class, ['token' => $token])
        ->set('documento', $rut)->set('password', 'clave-segura-123')->set('password_confirmation', 'clave-segura-123')
        ->set('acepta_politica', true)->call('activar')
        ->assertSet('duplicado', true)
        ->assertSee('Solicitar corrección')
        ->assertDontSee('Dueño Secreto');

    expect(session('correccion.apoderado_id'))->not->toBeNull();
});

test('si el ejecutivo ya registró el documento, debe coincidir al activar', function () {
    $rut = rutFicticio();
    $apoderado = crearFamilia(['documento' => $rut, 'email' => 'conrut@example.com']);
    app(ActivacionService::class)->enviar($apoderado);
    $token = null;
    Mail::assertQueued(ActivacionCuenta::class, function ($m) use (&$token) {
        $token = basename(parse_url($m->url, PHP_URL_PATH));

        return true;
    });

    Livewire::test(ActivarCuenta::class, ['token' => $token])
        ->set('documento', rutFicticio())->set('password', 'clave-segura-123')->set('password_confirmation', 'clave-segura-123')
        ->set('acepta_politica', true)->call('activar')
        ->assertHasErrors('documento');
});

test('el envío masivo omite correos compartidos y enlaces vigentes', function () {
    importadoConToken('ya.tiene.enlace@example.com');
    crearFamilia(['email' => 'nuevo1@example.com'])->update(['estado' => EstadoApoderado::Importado]);
    $a = crearFamilia(['email' => 'nuevo2@example.com']);
    $a->update(['estado' => EstadoApoderado::Importado]);
    // Dos apoderados con el mismo correo (caso de revisión de la importación).
    Apoderado::create(['nombre' => 'Otro Del Mismo Correo', 'email' => 'nuevo2@example.com', 'estado' => EstadoApoderado::Importado]);

    $this->actingAs(User::factory()->administrador()->conDosFactores()->create());

    Livewire::test(Activaciones::class)
        ->call('enviar')
        ->assertSet('resultado', ['enviados' => 1, 'omitidos_correo_compartido' => 2, 'omitidos_enlace_vigente' => 1]);
});

test('el correo de activación no incluye RUT ni teléfono', function () {
    $apoderado = crearFamilia(['telefono' => '+56933332222']);
    app(ActivacionService::class)->enviar($apoderado);

    Mail::assertQueued(ActivacionCuenta::class, function ($m) use ($apoderado) {
        $html = $m->render();

        return ! str_contains($html, '33332222') && ! str_contains($html, explode('-', $apoderado->documento_cifrado)[0]);
    });
});
