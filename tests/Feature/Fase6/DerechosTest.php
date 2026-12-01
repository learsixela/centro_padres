<?php

use App\Enums\EstadoDerecho;
use App\Enums\TipoDerecho;
use App\Livewire\Admin\SolicitudesDerechos;
use App\Livewire\Publico\MisDatos;
use App\Mail\SolicitudDerechoRecibida;
use App\Mail\SolicitudDerechoRespondida;
use App\Models\Apoderado;
use App\Models\Auditoria;
use App\Models\Hijo;
use App\Models\SolicitudDerecho;
use App\Models\User;
use App\Services\DerechosService;
use App\Services\Parametros;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    $this->admin = User::factory()->administrador()->conDosFactores()->create(['email' => 'admin@example.com']);
    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
    $this->rut = rutFicticio();
    $this->apoderado = crearFamilia(['documento' => $this->rut, 'email' => 'titular@example.com', 'nombre' => 'Titular Ficticio'], [['Hija Del Titular', '5']]);
    $this->otro = crearFamilia(['email' => 'otro@example.com', 'nombre' => 'Otro Ficticio'], [['Hijo De Otro', '6']]);
});

function ejercerDerecho(array $datos = [])
{
    $componente = Livewire::test(MisDatos::class);
    foreach (array_merge([
        'email' => 'titular@example.com',
        'documento' => test()->rut,
        'tipo' => 'acceso',
        'detalle' => 'Quiero saber qué datos tienen',
        'acepta_politica' => true,
    ], $datos) as $campo => $valor) {
        $componente->set($campo, $valor);
    }

    return $componente->call('enviar');
}

test('"Mis datos" registra la solicitud con plazo de 30 días corridos y avisa solo al correo registrado y a los administradores', function () {
    ejercerDerecho()
        ->assertHasNoErrors()
        ->assertSet('enviado', true)
        ->assertSee('Si los datos corresponden')
        ->assertDontSee('Titular Ficticio');

    $solicitud = SolicitudDerecho::sole();
    expect($solicitud->apoderado_id)->toBe($this->apoderado->id)
        ->and($solicitud->tipo)->toBe(TipoDerecho::Acceso)
        ->and($solicitud->estado)->toBe(EstadoDerecho::Pendiente)
        ->and($solicitud->plazo_respuesta->toDateString())->toBe(now()->addDays(30)->toDateString());

    Mail::assertQueued(SolicitudDerechoRecibida::class, fn ($m) => $m->hasTo('titular@example.com') && ! $m->paraAdministrador);
    Mail::assertQueued(SolicitudDerechoRecibida::class, fn ($m) => $m->hasTo('admin@example.com') && $m->paraAdministrador);
});

test('el plazo de respuesta es parametrizable', function () {
    app(Parametros::class)->set('plazo_respuesta_derechos_dias', 10);

    ejercerDerecho();

    expect(SolicitudDerecho::sole()->plazo_respuesta->toDateString())->toBe(now()->addDays(10)->toDateString());
});

test('el detalle se guarda cifrado', function () {
    ejercerDerecho(['detalle' => 'Texto libre muy privado']);

    expect(DB::table('solicitudes_derechos')->value('detalle'))->not->toContain('muy privado')
        ->and(SolicitudDerecho::sole()->detalle)->toBe('Texto libre muy privado');
});

test('un correo desconocido o un RUT distinto reciben la misma respuesta y no se crea nada', function () {
    ejercerDerecho(['email' => 'nadie@example.com'])->assertSet('enviado', true)->assertSee('Si los datos corresponden');
    ejercerDerecho(['documento' => rutFicticio()])->assertSet('enviado', true);

    expect(SolicitudDerecho::count())->toBe(0);
    Mail::assertNothingQueued();
});

test('"Mis datos" valida el tipo de derecho y el consentimiento, y tiene rate limit', function () {
    ejercerDerecho(['tipo' => 'borrar_todo', 'acepta_politica' => false])->assertHasErrors(['tipo', 'acepta_politica']);

    foreach (range(1, 5) as $i) {
        ejercerDerecho(['email' => "x{$i}@example.com"]);
    }
    ejercerDerecho()->assertHasErrors('email');
});

test('la bandeja de derechos es solo del administrador y marca las vencidas', function () {
    $solicitud = app(DerechosService::class)->crear($this->apoderado, TipoDerecho::Oposicion, 'Me opongo');
    $solicitud->update(['plazo_respuesta' => now()->subDay()]);

    Livewire::actingAs($this->ejecutivo)->test(SolicitudesDerechos::class)->assertForbidden();

    Livewire::actingAs($this->admin)->test(SolicitudesDerechos::class)
        ->assertSee('Oposición')
        ->assertSee('Vencida');
});

test('responder exige texto, envía la respuesta al correo registrado y queda auditado', function () {
    $solicitud = app(DerechosService::class)->crear($this->apoderado, TipoDerecho::Rectificacion, 'Mi teléfono cambió');
    Mail::fake();

    Livewire::actingAs($this->admin)->test(SolicitudesDerechos::class)
        ->call('abrir', $solicitud->id)
        ->call('responder')
        ->assertHasErrors('respuesta')
        ->set('respuesta', 'Actualizamos su teléfono.')
        ->call('responder')
        ->assertHasNoErrors();

    $solicitud->refresh();
    expect($solicitud->estado)->toBe(EstadoDerecho::Respondida)
        ->and($solicitud->respondida_por)->toBe($this->admin->id)
        ->and($solicitud->respondida_at)->not->toBeNull()
        ->and(Auditoria::where('accion', 'responder_derecho')->where('entidad_id', $solicitud->id)->exists())->toBeTrue();

    Mail::assertQueued(SolicitudDerechoRespondida::class, fn ($m) => $m->hasTo('titular@example.com'));
});

test('acceso/portabilidad: el JSON adjunto trae solo los datos del titular y su grupo', function () {
    $solicitud = app(DerechosService::class)->crear($this->apoderado, TipoDerecho::Portabilidad, null);

    $datos = app(DerechosService::class)->exportarDatos($this->apoderado);
    $json = json_encode($datos, JSON_UNESCAPED_UNICODE);

    expect($datos['apoderado']['nombre'])->toBe('Titular Ficticio')
        ->and($datos['apoderado']['documento'])->toBe($this->rut)
        ->and($json)->toContain('Hija Del Titular')
        ->and($json)->not->toContain('Hijo De Otro')
        ->and($json)->not->toContain('Otro Ficticio')
        ->and($datos)->toHaveKeys(['apoderado', 'grupos', 'consentimientos', 'generado_at']);

    Mail::fake();
    app(DerechosService::class)->responder($solicitud, $this->admin, 'Adjuntamos sus datos.', adjuntarDatos: true);

    Mail::assertQueued(SolicitudDerechoRespondida::class, fn ($m) => $m->hasTo('titular@example.com') && count($m->attachments()) === 1);
});

test('supresión: el administrador puede anonimizar al titular al responder', function () {
    $solicitud = app(DerechosService::class)->crear($this->apoderado, TipoDerecho::Supresion, null);

    Livewire::actingAs($this->admin)->test(SolicitudesDerechos::class)
        ->call('abrir', $solicitud->id)
        ->set('respuesta', 'Suprimimos sus datos personales; los montos se conservan por obligación contable.')
        ->set('anonimizar', true)
        ->call('responder')
        ->assertHasNoErrors();

    $apoderado = Apoderado::withTrashed()->find($this->apoderado->id);
    expect($apoderado->nombre)->toBe('Anonimizado')
        ->and($apoderado->email)->toBeNull()
        ->and($apoderado->documento_hash)->toBeNull()
        ->and($apoderado->telefono_cifrado)->toBeNull()
        ->and($apoderado->anonimizado_at)->not->toBeNull()
        ->and(Hijo::where('nombre', 'Hija Del Titular')->exists())->toBeFalse();

    // La respuesta se envió antes de borrar el correo.
    Mail::assertQueued(SolicitudDerechoRespondida::class, fn ($m) => $m->hasTo('titular@example.com'));
    // El otro grupo no se toca.
    expect(Apoderado::find($this->otro->id)->nombre)->toBe('Otro Ficticio');
});
