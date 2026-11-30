<?php

use App\Enums\EstadoApoderado;
use App\Enums\EstadoSolicitud;
use App\Enums\TipoSolicitud;
use App\Livewire\Panel\ApoderadosPorValidar;
use App\Livewire\Publico\Registro;
use App\Livewire\Publico\SolicitarCorreccion;
use App\Mail\SolicitudCorreccionRecibida;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Consentimiento;
use App\Models\Cuota;
use App\Models\Hijo;
use App\Models\SolicitudCorreccion;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    Notification::fake();
});

function formularioRegistro(array $cambios = []): Testable
{
    $datos = array_merge([
        'tipo_documento' => 'rut',
        'documento' => rutFicticio(),
        'nombre' => 'Apoderada Ficticia',
        'email' => 'apoderada.ficticia@example.com',
        'telefono' => '9 8765 4321',
        'password' => 'clave-segura-123',
        'password_confirmation' => 'clave-segura-123',
        'hijos' => [['nombre' => 'Hija Ficticia', 'nivel_id' => ''], ['nombre' => 'Hijo Ficticio', 'nivel_id' => '']],
        'acepta_politica' => true,
    ], $cambios);

    $componente = Livewire::test(Registro::class);
    foreach ($datos as $campo => $valor) {
        $componente->set($campo, $valor);
    }

    return $componente->call('registrar');
}

test('regla 11: el autorregistro crea apoderado pendiente, grupo, una sola cuota, hijos y consentimiento', function () {
    $rut = rutFicticio();

    formularioRegistro(['documento' => $rut])
        ->assertHasNoErrors()
        ->assertRedirect(route('verification.notice'));

    $apoderado = Apoderado::sole();
    expect($apoderado->estado)->toBe(EstadoApoderado::PendienteValidacion)
        ->and($apoderado->documento_cifrado)->toBe($rut)
        ->and($apoderado->telefono_cifrado)->toBe('+56987654321')
        ->and($apoderado->user)->not->toBeNull()
        ->and($apoderado->user->hasVerifiedEmail())->toBeFalse();

    $grupos = $apoderado->gruposIds();
    expect($grupos)->toHaveCount(1)
        ->and(Cuota::where('grupo_familiar_id', $grupos->first())->count())->toBe(1)
        ->and(Cuota::first()->monto)->toBe(AnioEscolar::activo()->monto_cuota)
        ->and(Consentimiento::where('apoderado_id', $apoderado->id)->value('version_politica'))->toBe('v1');

    $this->assertAuthenticatedAs($apoderado->user);
    Notification::assertSentTo($apoderado->user, VerifyEmail::class);
});

test('regla 11: un ejecutivo valida al apoderado autorregistrado', function () {
    formularioRegistro()->assertHasNoErrors();
    $apoderado = Apoderado::sole();

    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create());
    Livewire::test(ApoderadosPorValidar::class)
        ->assertSee($apoderado->nombre)
        ->call('validar', $apoderado->id);

    expect($apoderado->fresh()->estado)->toBe(EstadoApoderado::Activo);
});

test('el RUT inválido, el teléfono no chileno y la falta de consentimiento se rechazan', function () {
    formularioRegistro(['documento' => '12.345.678-9', 'telefono' => '22345678', 'acepta_politica' => false])
        ->assertHasErrors(['documento', 'telefono', 'acepta_politica']);

    expect(Apoderado::count())->toBe(0);
});

test('para un hijo nuevo basta el nombre', function () {
    formularioRegistro(['hijos' => [['nombre' => 'Solo Nombre', 'nivel_id' => '']]])->assertHasNoErrors();

    expect(Hijo::sole()->nivel_id)->toBeNull();
});

test('regla 7: documento duplicado no revela datos del registro existente', function () {
    $rut = rutFicticio();
    $existente = crearFamilia(['documento' => $rut, 'nombre' => 'Nombre Secreto Existente', 'email' => 'secreto.existente@example.com', 'telefono' => '+56955554444']);

    $componente = formularioRegistro(['documento' => $rut, 'email' => 'otra.persona@example.com'])
        ->assertHasNoErrors()
        ->assertSet('duplicado', true)
        ->assertSee('Este documento ya está registrado')
        ->assertSee('Solicitar corrección');

    $html = $componente->html();
    expect($html)->not->toContain('Nombre Secreto Existente')
        ->not->toContain('secreto.existente')
        ->not->toContain('955554444')
        ->not->toContain((string) $existente->id);

    // El snapshot de Livewire (lo que viaja al navegador) tampoco tiene el id ni datos.
    expect(json_encode($componente->snapshot))->not->toContain('apoderado_id')->not->toContain('Secreto');

    expect(Apoderado::count())->toBe(1)->and(User::where('rol', 'apoderado')->count())->toBe(0);
});

test('regla 7: si no coincide el documento, busca por correo', function () {
    crearFamilia(['email' => 'compartido.ficticio@example.com']);

    formularioRegistro(['email' => 'Compartido.Ficticio@example.com '])->assertSet('duplicado', true);

    expect(Apoderado::count())->toBe(1);
});

test('regla 7: "Solicitar corrección" crea la solicitud y avisa al correo registrado y a los administradores', function () {
    $rut = rutFicticio();
    $existente = crearFamilia(['documento' => $rut, 'email' => 'registrado@example.com']);
    $admin = User::factory()->administrador()->create(['email' => 'admin.ficticio@example.com']);

    formularioRegistro(['documento' => $rut, 'nombre' => 'Nueva Persona', 'email' => 'nueva.persona@example.com'])->assertSet('duplicado', true);

    Livewire::test(SolicitarCorreccion::class)
        ->assertSet('conContexto', true)
        ->assertSet('email', 'nueva.persona@example.com')
        ->set('tipo', 'cambio_apoderado')
        ->set('motivo', 'Soy la nueva apoderada de los alumnos desde marzo.')
        ->call('enviar')
        ->assertHasNoErrors()
        ->assertSet('enviada', true);

    $solicitud = SolicitudCorreccion::sole();
    expect($solicitud->apoderado_id)->toBe($existente->id)
        ->and($solicitud->tipo)->toBe(TipoSolicitud::CambioApoderado)
        ->and($solicitud->estado)->toBe(EstadoSolicitud::Pendiente)
        ->and($solicitud->solicitante_email)->toBe('nueva.persona@example.com')
        ->and($solicitud->datos_propuestos['documento'])->toBe($rut);

    // datos_propuestos va cifrado en la base.
    expect(DB::table('solicitudes_correccion')->value('datos_propuestos'))->not->toContain($rut);

    Mail::assertQueued(SolicitudCorreccionRecibida::class, fn ($m) => $m->hasTo('registrado@example.com') && ! $m->paraAdministrador);
    Mail::assertQueued(SolicitudCorreccionRecibida::class, fn ($m) => $m->hasTo($admin->email) && $m->paraAdministrador);
});

test('los correos de la solicitud no incluyen RUT ni teléfono', function () {
    $rut = rutFicticio();
    crearFamilia(['documento' => $rut, 'email' => 'registrado@example.com']);
    formularioRegistro(['documento' => $rut, 'telefono' => '9 7777 6666'])->assertSet('duplicado', true);
    Livewire::test(SolicitarCorreccion::class)->set('motivo', 'Mis datos quedaron mal escritos.')->call('enviar');

    Mail::assertQueued(SolicitudCorreccionRecibida::class, function ($mail) use ($rut) {
        $html = $mail->render();

        return ! str_contains($html, $rut) && ! str_contains($html, '77776666') && ! str_contains($html, explode('-', $rut)[0]);
    });
});

test('el formulario público sin contexto responde igual haya o no coincidencia', function () {
    $rut = rutFicticio();
    crearFamilia(['documento' => $rut]);

    $conCoincidencia = Livewire::test(SolicitarCorreccion::class)
        ->set('nombre', 'Alguien')->set('email', 'alguien@example.com')
        ->set('documento', $rut)->set('motivo', 'Necesito corregir mis datos.')
        ->call('enviar');

    $sinCoincidencia = Livewire::test(SolicitarCorreccion::class)
        ->set('nombre', 'Otra')->set('email', 'otra@example.com')
        ->set('documento', rutFicticio())->set('motivo', 'Necesito corregir mis datos.')
        ->call('enviar');

    expect($conCoincidencia->html())->toContain('Recibimos tu solicitud');
    expect($sinCoincidencia->html())->toContain('Recibimos tu solicitud');
    expect(SolicitudCorreccion::count())->toBe(1);
});

test('regla 7: la detección de duplicados tiene rate limit de 5 por minuto por IP', function () {
    $rut = rutFicticio();
    crearFamilia(['documento' => $rut]);

    foreach (range(1, 5) as $i) {
        formularioRegistro(['documento' => $rut])->assertSet('duplicado', true);
    }

    formularioRegistro(['documento' => $rut])
        ->assertSet('duplicado', false)
        ->assertHasErrors('documento');
});
