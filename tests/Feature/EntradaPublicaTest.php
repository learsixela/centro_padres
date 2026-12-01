<?php

use App\Models\User;

/*
| Entrada pública (Cloudflare Tunnel): nginx marca la petición con la
| variable de servidor CPP_ENTRADA=publica (no es una cabecera HTTP, así que
| el cliente no puede falsearla). Por ahí solo existen los formularios de
| apoderados; el login y el panel solo por la entrada interna (Tailscale).
*/

beforeEach(fn () => sembrarBase());

function publica(): array
{
    return ['CPP_ENTRADA' => 'publica'];
}

test('por la entrada pública responden los formularios de apoderados', function (string $ruta) {
    $this->withServerVariables(publica())->get($ruta)->assertOk();
})->with(['/', '/privacidad', '/registro', '/solicitar-correccion', '/informar-transferencia', '/consultar-cuota', '/libros', '/mis-datos', '/up']);

test('por la entrada pública no existen el login, el panel ni la administración', function (string $ruta) {
    $this->withServerVariables(publica())->get($ruta)->assertNotFound();
})->with(['/login', '/forgot-password', '/two-factor-challenge', '/panel', '/panel/buscar', '/panel/admin/usuarios', '/inicio', '/perfil', '/seguridad/dos-factores', '/dashboard']);

test('por la entrada pública no se pueden subir archivos a Livewire', function () {
    $this->withServerVariables(publica())->post('/livewire/upload-file')->assertNotFound();
});

test('ni siquiera con sesión iniciada se entra al panel por la entrada pública', function () {
    $admin = User::factory()->administrador()->conDosFactores()->create();

    $this->actingAs($admin)->withServerVariables(publica())->get('/panel')->assertNotFound();
});

test('la portada pública no muestra el enlace de ingreso del personal', function () {
    $this->get('/')->assertSee('Ingreso del personal');
    $this->withServerVariables(publica())->get('/')->assertDontSee('Ingreso del personal');
});

test('una cabecera HTTP no sirve para marcar ni desmarcar la entrada', function () {
    // Una cabecera llega como HTTP_CPP_ENTRADA, no como CPP_ENTRADA.
    $this->withHeaders(['CPP-ENTRADA' => 'publica'])->get('/login')->assertOk();
    $this->withServerVariables(publica())->withHeaders(['CPP-ENTRADA' => 'interna'])->get('/login')->assertNotFound();
});

test('por la entrada interna (o sin marca) el login funciona como siempre', function () {
    $this->withServerVariables(['CPP_ENTRADA' => 'interna'])->get('/login')->assertOk();
    $this->get('/login')->assertOk();
});
