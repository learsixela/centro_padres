<?php

use App\Enums\Rol;
use App\Models\User;

beforeEach(fn () => sembrarBase());

test('un invitado es enviado al login', function (string $ruta) {
    $this->get(route($ruta))->assertRedirect(route('login'));
})->with(['panel', 'panel.buscar', 'admin.parametros', 'admin.usuarios', 'admin.auditoria', 'admin.solicitudes']);

test('solo existen roles de personal: los apoderados no tienen cuenta', function () {
    expect(array_keys(Rol::opciones()))->toBe(['ejecutivo', 'administrador']);
});

test('un ejecutivo accede al panel pero no a la administración', function () {
    $ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();

    $this->actingAs($ejecutivo)->get(route('panel'))->assertOk();
    $this->actingAs($ejecutivo)->get(route('panel.buscar'))->assertOk();

    foreach (['admin.parametros', 'admin.usuarios', 'admin.auditoria', 'admin.solicitudes', 'admin.importacion'] as $ruta) {
        $this->actingAs($ejecutivo)->get(route($ruta))->assertForbidden();
    }
});

test('un administrador con 2FA accede a la administración', function (string $ruta) {
    $this->actingAs(User::factory()->administrador()->conDosFactores()->create())
        ->get(route($ruta))
        ->assertOk();
})->with(['panel', 'admin.parametros', 'admin.usuarios', 'admin.auditoria', 'admin.solicitudes']);

test('el inicio redirige al panel', function () {
    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create())
        ->get(route('inicio'))
        ->assertRedirect('/panel');
});

test('el menú muestra solo los enlaces del rol', function () {
    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create())
        ->get(route('panel'))
        ->assertSee('Buscar')
        ->assertDontSee('Auditoría')
        ->assertDontSee('Solicitudes');

    $this->actingAs(User::factory()->administrador()->conDosFactores()->create())
        ->get(route('panel'))
        ->assertSee('Solicitudes')
        ->assertSee('Auditoría');
});
