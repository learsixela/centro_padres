<?php

use App\Enums\EstadoSolicitud;
use App\Enums\TipoSolicitud;
use App\Livewire\Admin\SolicitudesCorreccion;
use App\Mail\ActivacionCuenta;
use App\Mail\SolicitudCorreccionResuelta;
use App\Models\Apoderado;
use App\Models\ApoderadoHijo;
use App\Models\Auditoria;
use App\Models\GrupoFamiliar;
use App\Models\SolicitudCorreccion;
use App\Models\User;
use App\Services\SolicitudCorreccionService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    $this->admin = User::factory()->administrador()->conDosFactores()->create();
});

function solicitud(Apoderado $registrado, TipoSolicitud $tipo, array $propuestos = []): SolicitudCorreccion
{
    return app(SolicitudCorreccionService::class)->crear(
        $registrado,
        $propuestos['nombre'] ?? 'Solicitante Ficticio',
        $propuestos['email'] ?? 'solicitante@example.com',
        $propuestos,
        'Motivo ficticio de la solicitud.',
        $tipo,
    );
}

test('solo un administrador ve y resuelve solicitudes', function () {
    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create())
        ->get(route('admin.solicitudes'))
        ->assertForbidden();

    $this->actingAs($this->admin)->get(route('admin.solicitudes'))->assertOk();
});

test('aprobar una corrección aplica solo los campos marcados', function () {
    $apoderado = crearFamilia(['email' => 'viejo@example.com', 'telefono' => '+56911110000']);
    $nuevoRut = rutFicticio();
    $s = solicitud($apoderado, TipoSolicitud::CorreccionDatos, [
        'email' => 'nuevo@example.com', 'telefono' => '+56922220000', 'tipo_documento' => 'rut', 'documento' => $nuevoRut,
    ]);

    $this->actingAs($this->admin);
    Livewire::test(SolicitudesCorreccion::class)
        ->call('abrir', $s->id)
        ->set('campos', ['email', 'documento'])
        ->call('aprobar')
        ->assertHasNoErrors();

    $apoderado->refresh();
    expect($apoderado->email)->toBe('nuevo@example.com')
        ->and($apoderado->documento_cifrado)->toBe($nuevoRut)
        ->and($apoderado->telefono_cifrado)->toBe('+56911110000')
        ->and($s->fresh()->estado)->toBe(EstadoSolicitud::Aprobada)
        ->and($s->fresh()->revisado_por)->toBe($this->admin->id);

    // El helper usa el correo propuesto como correo del solicitante.
    Mail::assertQueued(SolicitudCorreccionResuelta::class, fn ($m) => $m->hasTo('nuevo@example.com'));
});

test('regla 8: el cambio de apoderado cierra los vínculos anteriores y la cuota se queda en el grupo', function () {
    $anterior = crearFamilia(hijos: ['Hijo Uno', 'Hija Dos']);
    $user = User::factory()->create(['email' => $anterior->email]);
    $anterior->update(['user_id' => $user->id]);
    $grupo = GrupoFamiliar::find($anterior->gruposIds()->first());
    $cuota = $grupo->cuotas()->first();
    $cuota->update(['estado' => 'pagada']); // simulamos que ya estaba pagada

    $rutNuevo = rutFicticio();
    $s = solicitud($anterior, TipoSolicitud::CambioApoderado, [
        'nombre' => 'Nueva Apoderada Ficticia', 'email' => 'nueva.apoderada@example.com', 'tipo_documento' => 'rut', 'documento' => $rutNuevo,
    ]);

    app(SolicitudCorreccionService::class)->aprobar($s, $this->admin);

    // Vínculos anteriores cerrados con motivo, nuevos vigentes.
    $cerrados = ApoderadoHijo::where('apoderado_id', $anterior->id)->get();
    expect($cerrados)->toHaveCount(2)
        ->and($cerrados->every(fn ($v) => $v->vigente_hasta !== null && str_contains($v->motivo_cierre, 'Cambio de apoderado')))->toBeTrue();

    $nuevo = Apoderado::where('email', 'nueva.apoderada@example.com')->sole();
    expect($nuevo->vinculosVigentes()->count())->toBe(2)
        ->and($nuevo->documento_cifrado)->toBe($rutNuevo)
        ->and($nuevo->gruposIds()->all())->toBe([$grupo->id]);

    // La cuota sigue en el mismo grupo, pagada.
    expect($cuota->fresh()->grupo_familiar_id)->toBe($grupo->id)
        ->and($cuota->fresh()->estado->value)->toBe('pagada');

    // El nuevo apoderado ve el grupo; el anterior ya no.
    $userNuevo = User::factory()->create(['email' => $nuevo->email]);
    $nuevo->update(['user_id' => $userNuevo->id]);
    expect($userNuevo->fresh()->can('view', $grupo))->toBeTrue()
        ->and($user->fresh()->can('view', $grupo))->toBeFalse();

    Mail::assertQueued(ActivacionCuenta::class, fn ($m) => $m->hasTo('nueva.apoderada@example.com'));
    expect(Auditoria::where('accion', 'cambio_apoderado')->exists())->toBeTrue();
});

test('el cambio de apoderado rechaza un documento que ya pertenece a otro apoderado', function () {
    $anterior = crearFamilia();
    $otroRut = rutFicticio();
    crearFamilia(['documento' => $otroRut]);
    $s = solicitud($anterior, TipoSolicitud::CambioApoderado, ['tipo_documento' => 'rut', 'documento' => $otroRut]);

    $this->actingAs($this->admin);
    Livewire::test(SolicitudesCorreccion::class)
        ->call('abrir', $s->id)
        ->call('aprobar')
        ->assertHasErrors('comentario');

    expect($s->fresh()->estado)->toBe(EstadoSolicitud::Pendiente)
        ->and($anterior->vinculosVigentes()->count())->toBe(1);
});

test('rechazar exige comentario y avisa al solicitante', function () {
    $s = solicitud(crearFamilia(), TipoSolicitud::CorreccionDatos, ['email' => 'x@example.com']);
    $this->actingAs($this->admin);

    Livewire::test(SolicitudesCorreccion::class)->call('abrir', $s->id)->call('rechazar')->assertHasErrors('comentario');

    Livewire::test(SolicitudesCorreccion::class)
        ->call('abrir', $s->id)
        ->set('comentario', 'No pudimos verificar la identidad.')
        ->call('rechazar')
        ->assertHasNoErrors();

    expect($s->fresh()->estado)->toBe(EstadoSolicitud::Rechazada);
    Mail::assertQueued(SolicitudCorreccionResuelta::class);
});

test('una solicitud resuelta no se puede volver a resolver', function () {
    $s = solicitud(crearFamilia(), TipoSolicitud::CorreccionDatos);
    app(SolicitudCorreccionService::class)->rechazar($s, $this->admin, 'No corresponde.');

    app(SolicitudCorreccionService::class)->aprobar($s->fresh(), $this->admin);
})->throws(InvalidArgumentException::class);
