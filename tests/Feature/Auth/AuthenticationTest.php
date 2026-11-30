<?php

use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Volt\Volt;

test('la pantalla de login se muestra en español', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSeeVolt('pages.auth.login')
        ->assertSee('Ingresar')
        ->assertSee('Contraseña');
});

test('un usuario sin 2FA ingresa (y luego el panel le exigirá configurarlo)', function () {
    $user = User::factory()->create();

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('inicio', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->ultimo_acceso_at)->not->toBeNull();
});

test('no ingresa con contraseña incorrecta', function () {
    $user = User::factory()->create();

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'incorrecta')
        ->call('login')
        ->assertHasErrors('form.email')
        ->assertNoRedirect();

    $this->assertGuest();
});

test('un usuario desactivado no puede ingresar', function () {
    $user = User::factory()->inactivo()->create();

    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.email');

    $this->assertGuest();
});

test('un usuario desactivado con sesión abierta es expulsado', function () {
    $user = User::factory()->create();
    $this->actingAs($user);
    $user->update(['activo' => false]);

    $this->get('/inicio')->assertRedirect(route('login'));
    $this->assertGuest();
});

test('el login tiene rate limit de 5 intentos por minuto', function () {
    $user = User::factory()->create();
    RateLimiter::clear(strtolower($user->email).'|127.0.0.1');

    foreach (range(1, 5) as $i) {
        Volt::test('pages.auth.login')
            ->set('form.email', $user->email)
            ->set('form.password', 'incorrecta')
            ->call('login');
    }

    // El sexto intento queda bloqueado aunque la contraseña sea correcta.
    Volt::test('pages.auth.login')
        ->set('form.email', $user->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.email');

    $this->assertGuest();
});

test('el menú de navegación se muestra', function () {
    sembrarBase();
    $this->actingAs(User::factory()->conDosFactores()->create());

    $this->get('/panel')
        ->assertOk()
        ->assertSeeVolt('layout.navigation');
});

test('el usuario puede cerrar sesión', function () {
    $this->actingAs(User::factory()->create());

    Volt::test('layout.navigation')
        ->call('logout')
        ->assertHasNoErrors()
        ->assertRedirect('/');

    $this->assertGuest();
});

test('el registro genérico de Breeze está deshabilitado', function () {
    $this->get('/register')->assertNotFound();
});
