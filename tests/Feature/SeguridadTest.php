<?php

use App\Enums\Rol;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Volt\Volt;

test('las respuestas incluyen las cabeceras de seguridad', function () {
    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy');
});

test('la página de inicio y la política de privacidad son públicas y muestran al responsable', function () {
    sembrarBase();

    $this->get('/')->assertOk()->assertSee('$12.000')->assertSee(config('cpp.responsable.nombre'));

    $this->get('/privacidad')
        ->assertOk()
        ->assertSee('PENDIENTE DE REVISIÓN LEGAL')
        ->assertSee(config('cpp.responsable.nombre'));
});

test('recuperar contraseña no revela si el correo existe', function () {
    Notification::fake();
    $user = User::factory()->create();

    $existe = Volt::test('pages.auth.forgot-password')->set('email', $user->email)->call('sendPasswordResetLink');
    $noExiste = Volt::test('pages.auth.forgot-password')->set('email', 'nadie@example.com')->call('sendPasswordResetLink');

    $existe->assertHasNoErrors()->assertSee(__('passwords.sent'));
    $noExiste->assertHasNoErrors()->assertSee(__('passwords.sent'));

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

test('la zona horaria y el idioma son los de Chile', function () {
    expect(config('app.timezone'))->toBe('America/Santiago')
        ->and(app()->getLocale())->toBe('es');
});

test('la sesión usa cookies httponly y cifradas', function () {
    expect(config('session.http_only'))->toBeTrue()
        ->and(config('session.encrypt'))->toBeTrue();
});

test('existe la macro para tablas con soft delete y motivo', function () {
    expect(Blueprint::hasMacro('eliminacionConMotivo'))->toBeTrue();
});

test('cpp:crear-admin crea un administrador con la contraseña pedida en forma oculta', function () {
    $this->artisan('cpp:crear-admin', ['--nombre' => 'Admin Ficticio', '--email' => 'Admin@Example.com'])
        ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'clave-muy-segura-123')
        ->expectsQuestion('Repite la contraseña', 'clave-muy-segura-123')
        ->assertSuccessful();

    $admin = User::where('email', 'admin@example.com')->sole();
    expect($admin->rol)->toBe(Rol::Administrador)
        ->and(Hash::check('clave-muy-segura-123', $admin->password))->toBeTrue()
        ->and($admin->hasEnabledTwoFactorAuthentication())->toBeFalse();
});

test('cpp:crear-admin rechaza contraseñas cortas o que no coinciden', function () {
    $this->artisan('cpp:crear-admin', ['--nombre' => 'Admin', '--email' => 'a@example.com'])
        ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'corta')
        ->expectsQuestion('Repite la contraseña', 'otra')
        ->assertFailed();

    expect(User::count())->toBe(0);
});
