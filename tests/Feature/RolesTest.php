<?php

use App\Models\User;

beforeEach(fn () => sembrarBase());

test('un invitado es enviado al login', function (string $ruta) {
    $this->get(route($ruta))->assertRedirect(route('login'));
})->with(['inicio', 'panel', 'admin.parametros', 'admin.usuarios', 'admin.auditoria']);

test('un apoderado no accede al panel ni a la administración', function (string $ruta) {
    $this->actingAs(User::factory()->create())
        ->get(route($ruta))
        ->assertForbidden();
})->with(['panel', 'admin.parametros', 'admin.usuarios', 'admin.auditoria']);

test('un ejecutivo accede al panel pero no a la administración', function () {
    $ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();

    $this->actingAs($ejecutivo)->get(route('panel'))->assertOk();

    foreach (['admin.parametros', 'admin.usuarios', 'admin.auditoria'] as $ruta) {
        $this->actingAs($ejecutivo)->get(route($ruta))->assertForbidden();
    }
});

test('un administrador con 2FA accede a la administración', function (string $ruta) {
    $this->actingAs(User::factory()->administrador()->conDosFactores()->create())
        ->get(route($ruta))
        ->assertOk();
})->with(['panel', 'admin.parametros', 'admin.usuarios', 'admin.auditoria']);

test('el inicio redirige al personal al panel', function () {
    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create())
        ->get(route('inicio'))
        ->assertRedirect(route('panel'));
});

test('el menú muestra solo los enlaces del rol', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('mi-familia'))
        ->assertSee('Mi familia')
        ->assertDontSee('Auditoría');

    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create())
        ->get(route('panel'))
        ->assertSee('Panel')
        ->assertDontSee('Auditoría');
});
