<?php

use App\Livewire\Seguridad\DosFactores;
use App\Models\User;
use Livewire\Livewire;
use Livewire\Volt\Volt;

beforeEach(fn () => sembrarBase());

test('un usuario con 2FA pasa por el desafío y no queda autenticado solo con la contraseña', function () {
    $admin = User::factory()->administrador()->conDosFactores()->create();

    Volt::test('pages.auth.login')
        ->set('form.email', $admin->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
    expect(session('login.id'))->toBe($admin->id);
});

test('el desafío con un código TOTP válido inicia la sesión', function () {
    $admin = User::factory()->administrador()->conDosFactores()->create();
    session(['login.id' => $admin->id, 'login.remember' => false, 'login.expira' => now()->addMinutes(5)->getTimestamp()]);

    Volt::test('pages.auth.two-factor-challenge')
        ->set('code', codigoTotp())
        ->call('verificar')
        ->assertHasNoErrors()
        ->assertRedirect(route('inicio', absolute: false));

    $this->assertAuthenticatedAs($admin);
    expect(session()->has('login.id'))->toBeFalse();
});

test('el desafío rechaza un código inválido', function () {
    $admin = User::factory()->administrador()->conDosFactores()->create();
    session(['login.id' => $admin->id, 'login.expira' => now()->addMinutes(5)->getTimestamp()]);

    Volt::test('pages.auth.two-factor-challenge')
        ->set('code', '000000')
        ->call('verificar')
        ->assertHasErrors('code');

    $this->assertGuest();
});

test('el desafío expira y vuelve al login', function () {
    $admin = User::factory()->administrador()->conDosFactores()->create();
    session(['login.id' => $admin->id, 'login.expira' => now()->subMinute()->getTimestamp()]);

    Volt::test('pages.auth.two-factor-challenge')
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(session()->has('login.id'))->toBeFalse();
});

test('sin un login pendiente el desafío vuelve al login', function () {
    $this->get(route('two-factor.login'))->assertRedirect(route('login'));

    Volt::test('pages.auth.two-factor-challenge')->assertRedirect(route('login'));
});

test('el desafío tiene rate limit', function () {
    $admin = User::factory()->administrador()->conDosFactores()->create();
    session(['login.id' => $admin->id, 'login.expira' => now()->addMinutes(5)->getTimestamp()]);

    foreach (range(1, 5) as $i) {
        Volt::test('pages.auth.two-factor-challenge')->set('code', '000000')->call('verificar');
    }

    Volt::test('pages.auth.two-factor-challenge')
        ->set('code', codigoTotp())
        ->call('verificar')
        ->assertHasErrors('code');

    $this->assertGuest();
});

test('un código de recuperación sirve una sola vez', function () {
    $admin = User::factory()->administrador()->conDosFactores()->create();
    session(['login.id' => $admin->id, 'login.expira' => now()->addMinutes(5)->getTimestamp()]);

    Volt::test('pages.auth.two-factor-challenge')
        ->call('alternar')
        ->set('recovery_code', 'codigo-uno-11111')
        ->call('verificar')
        ->assertHasNoErrors();

    $this->assertAuthenticatedAs($admin);
    expect($admin->fresh()->recoveryCodes())->not->toContain('codigo-uno-11111');
});

test('el personal sin 2FA es enviado a configurarlo al entrar al panel', function (string $rol) {
    $user = User::factory()->{$rol}()->create();

    $this->actingAs($user)
        ->get(route('panel'))
        ->assertRedirect(route('seguridad.dos-factores'));
})->with(['administrador', 'ejecutivo']);

test('el personal con 2FA accede al panel', function () {
    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create())
        ->get(route('panel'))
        ->assertOk()
        ->assertSee('Panel del Centro de Padres');
});

test('se puede activar y confirmar el 2FA', function () {
    $admin = User::factory()->administrador()->create();
    $this->actingAs($admin);

    Livewire::test(DosFactores::class)->call('habilitar');

    $admin->refresh();
    expect($admin->two_factor_secret)->not->toBeNull()
        ->and($admin->hasEnabledTwoFactorAuthentication())->toBeFalse();

    $secreto = decrypt($admin->two_factor_secret);

    Livewire::test(DosFactores::class)
        ->set('codigo', codigoTotp($secreto))
        ->call('confirmar')
        ->assertHasNoErrors()
        ->assertSet('mostrarCodigosRecuperacion', true);

    expect($admin->fresh()->hasEnabledTwoFactorAuthentication())->toBeTrue();
});

test('confirmar con un código erróneo no activa el 2FA', function () {
    $admin = User::factory()->administrador()->create();
    $this->actingAs($admin);

    Livewire::test(DosFactores::class)
        ->call('habilitar')
        ->set('codigo', '000000')
        ->call('confirmar')
        ->assertHasErrors('codigo');

    expect($admin->fresh()->hasEnabledTwoFactorAuthentication())->toBeFalse();
});

test('el personal no puede desactivar su 2FA', function () {
    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create());

    Livewire::test(DosFactores::class)
        ->call('deshabilitar')
        ->assertForbidden();
});

test('la pantalla de 2FA exige confirmar la contraseña', function () {
    $this->actingAs(User::factory()->administrador()->create())
        ->get(route('seguridad.dos-factores'))
        ->assertRedirect(route('password.confirm'));
});

test('con CPP_EXIGIR_2FA=false no se pide el código ni se obliga a configurarlo, y el panel lo advierte', function () {
    config(['cpp.exigir_dos_factores' => false]);
    $conDosFactores = User::factory()->administrador()->conDosFactores()->create();
    $sinDosFactores = User::factory()->ejecutivo()->create();

    Volt::test('pages.auth.login')
        ->set('form.email', $conDosFactores->email)
        ->set('form.password', 'password')
        ->call('login')
        ->assertRedirect(route('inicio', absolute: false));
    $this->assertAuthenticatedAs($conDosFactores);

    $this->actingAs($sinDosFactores)->get(route('panel'))
        ->assertOk()
        ->assertSee('verificación en dos pasos está');
});

test('por defecto la verificación en dos pasos es obligatoria', function () {
    expect(config('cpp.exigir_dos_factores'))->toBeTrue()
        ->and(User::dosFactoresExigidos())->toBeTrue();
});
