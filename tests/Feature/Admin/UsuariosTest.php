<?php

use App\Enums\Rol;
use App\Livewire\Admin\Usuarios;
use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    $this->admin = User::factory()->administrador()->conDosFactores()->create();
    $this->actingAs($this->admin);
});

test('ver el listado de usuarios queda auditado', function () {
    Livewire::test(Usuarios::class)->assertOk();

    expect(Auditoria::where('accion', 'ver_listado')->where('entidad', 'User')->where('user_id', $this->admin->id)->exists())->toBeTrue();
});

test('el administrador crea un ejecutivo y se le envía el enlace para definir contraseña', function () {
    Notification::fake();

    Livewire::test(Usuarios::class)
        ->set('nuevoNombre', 'Ejecutiva Ficticia')
        ->set('nuevoEmail', 'ejecutiva@example.com')
        ->set('nuevoRol', 'ejecutivo')
        ->call('crear')
        ->assertHasNoErrors();

    $nuevo = User::where('email', 'ejecutiva@example.com')->sole();
    expect($nuevo->rol)->toBe(Rol::Ejecutivo);

    Notification::assertSentTo($nuevo, ResetPassword::class);
});

test('el administrador cambia el rol y desactiva a otro usuario', function () {
    $otro = User::factory()->ejecutivo()->create();

    Livewire::test(Usuarios::class)
        ->call('cambiarRol', $otro->id, 'administrador')
        ->call('alternarActivo', $otro->id);

    $otro->refresh();
    expect($otro->rol)->toBe(Rol::Administrador)
        ->and($otro->activo)->toBeFalse();
});

test('un administrador no puede quitarse a sí mismo el acceso', function () {
    Livewire::test(Usuarios::class)
        ->call('cambiarRol', $this->admin->id, 'apoderado')
        ->assertForbidden();

    Livewire::test(Usuarios::class)
        ->call('alternarActivo', $this->admin->id)
        ->assertForbidden();

    expect($this->admin->fresh()->rol)->toBe(Rol::Administrador);
});

test('un rol inválido se rechaza', function () {
    $otro = User::factory()->ejecutivo()->create();

    Livewire::test(Usuarios::class)
        ->call('cambiarRol', $otro->id, 'superusuario')
        ->assertStatus(422);
});
