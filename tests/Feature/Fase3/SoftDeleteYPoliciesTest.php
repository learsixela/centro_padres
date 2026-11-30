<?php

use App\Enums\TipoDocumento;
use App\Livewire\Apoderado\Consentimiento;
use App\Livewire\Apoderado\MiFamilia;
use App\Livewire\Panel\Buscador;
use App\Livewire\Panel\FichaGrupo;
use App\Livewire\Panel\Papelera;
use App\Models\Auditoria;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\User;
use App\Services\DocumentoHasher;
use App\Services\Parametros;
use App\Services\Rut;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
});

test('regla 10: eliminar desde la ficha exige motivo y queda auditado', function () {
    $apoderado = crearFamilia(hijos: ['Hijo A', 'Hijo B']);
    $grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $hijo = $grupo->hijos()->first();
    $this->actingAs($this->ejecutivo);

    Livewire::test(FichaGrupo::class, ['grupo' => $grupo->id])
        ->call('pedirMotivo', 'hijo', $hijo->id)
        ->set('motivo', '')
        ->call('confirmar')
        ->assertHasErrors('motivo');

    expect($hijo->fresh()->trashed())->toBeFalse();

    Livewire::test(FichaGrupo::class, ['grupo' => $grupo->id])
        ->call('pedirMotivo', 'hijo', $hijo->id)
        ->set('motivo', 'Se cambió de colegio')
        ->call('confirmar')
        ->assertHasNoErrors();

    $this->assertSoftDeleted('hijos', ['id' => $hijo->id, 'delete_reason' => 'Se cambió de colegio', 'deleted_by' => $this->ejecutivo->id]);

    $registro = Auditoria::where('accion', 'eliminar')->where('entidad', 'Hijo')->sole();
    expect($registro->cambios['motivo'])->toBe('Se cambió de colegio')
        ->and($registro->user_id)->toBe($this->ejecutivo->id);
});

test('eliminar un apoderado desactiva su cuenta y restaurarlo la reactiva', function () {
    $user = apoderadoConCuenta();
    $apoderado = $user->apoderado;
    $grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $this->actingAs($this->ejecutivo);

    Livewire::test(FichaGrupo::class, ['grupo' => $grupo->id])
        ->call('pedirMotivo', 'apoderado', $apoderado->id)
        ->set('motivo', 'Ya no es apoderado')
        ->call('confirmar');

    expect($apoderado->fresh()->trashed())->toBeTrue()
        ->and($user->fresh()->activo)->toBeFalse();

    Livewire::test(Papelera::class)
        ->set('tipo', 'apoderados')
        ->assertSee($apoderado->nombre)
        ->set('restaurando', $apoderado->id)
        ->set('motivo', 'Eliminado por error')
        ->call('restaurar')
        ->assertHasNoErrors();

    expect($apoderado->fresh()->trashed())->toBeFalse()
        ->and($apoderado->fresh()->delete_reason)->toBeNull()
        ->and($user->fresh()->activo)->toBeTrue()
        ->and(Auditoria::where('accion', 'restaurar')->where('entidad', 'Apoderado')->value('cambios'))->toBe(['motivo' => 'Eliminado por error']);
});

test('un hijo no se restaura si su grupo sigue eliminado', function () {
    $apoderado = crearFamilia();
    $grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $hijo = $grupo->hijos()->first();
    $this->actingAs($this->ejecutivo);
    $hijo->eliminarConMotivo('Error de digitación');
    $grupo->eliminarConMotivo('Familia duplicada');

    Livewire::test(Papelera::class)
        ->set('tipo', 'hijos')
        ->set('restaurando', $hijo->id)
        ->set('motivo', 'Restaurar hijo')
        ->call('restaurar')
        ->assertHasErrors('motivo');
});

test('policies: un apoderado no puede ver otro grupo', function () {
    $user = apoderadoConCuenta(['Mi Hijo Ficticio']);
    $otra = crearFamilia(['nombre' => 'Otra Familia Ficticia'], ['Hijo Ajeno Ficticio']);
    $grupoAjeno = GrupoFamiliar::find($otra->gruposIds()->first());
    $grupoPropio = GrupoFamiliar::find($user->apoderado->gruposIds()->first());

    expect($user->can('view', $grupoPropio))->toBeTrue()
        ->and($user->can('view', $grupoAjeno))->toBeFalse()
        ->and($user->can('view', $grupoAjeno->hijos()->first()))->toBeFalse()
        ->and($user->can('view', $otra))->toBeFalse();

    $this->actingAs($user)->get(route('panel.grupo', $grupoAjeno))->assertForbidden();

    $this->actingAs($user)->get(route('mi-familia'))
        ->assertOk()
        ->assertSee('Mi Hijo Ficticio')
        ->assertDontSee('Hijo Ajeno Ficticio')
        ->assertDontSee('Otra Familia Ficticia');
});

test('un apoderado no puede agregar hijos a un grupo ajeno', function () {
    $user = apoderadoConCuenta();
    $grupoAjeno = GrupoFamiliar::find(crearFamilia()->gruposIds()->first());

    Livewire::actingAs($user)->test(MiFamilia::class)
        ->set('grupoNuevoHijo', $grupoAjeno->id)
        ->set('nombreHijo', 'Intruso')
        ->call('agregarHijo')
        ->assertForbidden();

    expect(Hijo::where('nombre', 'Intruso')->exists())->toBeFalse();
});

test('el apoderado agrega un hijo a su propio grupo', function () {
    $user = apoderadoConCuenta();
    $grupo = $user->apoderado->gruposIds()->first();

    Livewire::actingAs($user)->test(MiFamilia::class)
        ->set('grupoNuevoHijo', $grupo)
        ->set('nombreHijo', 'Hijo Nuevo Ficticio')
        ->call('agregarHijo')
        ->assertHasNoErrors();

    $hijo = Hijo::where('nombre', 'Hijo Nuevo Ficticio')->sole();
    expect($hijo->grupo_familiar_id)->toBe($grupo)
        ->and($hijo->vinculos()->where('apoderado_id', $user->apoderado->id)->exists())->toBeTrue();
});

test('un apoderado no edita nivel ni curso de sus hijos', function () {
    $user = apoderadoConCuenta();
    $hijo = Hijo::where('grupo_familiar_id', $user->apoderado->gruposIds()->first())->first();

    expect($user->can('update', $hijo))->toBeFalse()
        ->and($this->ejecutivo->can('update', $hijo))->toBeTrue();
});

test('el buscador encuentra por documento usando el hash, por hijo y por código', function () {
    $rut = rutFicticio();
    $apoderado = crearFamilia(['documento' => $rut, 'nombre' => 'Persona Buscable'], ['Niña Buscable']);
    $grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $this->actingAs($this->ejecutivo);

    $formateado = Rut::formatear($rut);
    Livewire::test(Buscador::class)->set('por', 'documento')->set('q', $formateado)->assertSee($grupo->codigo);
    Livewire::test(Buscador::class)->set('por', 'hijo')->set('q', 'Buscable')->assertSee($grupo->codigo);
    Livewire::test(Buscador::class)->set('por', 'apoderado')->set('q', 'Persona Busc')->assertSee($grupo->codigo);
    Livewire::test(Buscador::class)->set('por', 'codigo')->set('q', $grupo->codigo)->assertSee('Persona Buscable');

    // El documento en claro no está en la base: solo cifrado + hash.
    expect(DB::table('apoderados')->where('id', $apoderado->id)->value('documento_cifrado'))->not->toContain(explode('-', $rut)[0]);
});

test('el documento_hash usa APP_HASH_KEY y no APP_KEY', function () {
    $hasher = app(DocumentoHasher::class);
    $antes = $hasher->hash(TipoDocumento::Rut, '12345678-5');

    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    expect($hasher->hash(TipoDocumento::Rut, '12345678-5'))->toBe($antes);

    config(['cpp.hash_key' => 'base64:'.base64_encode(random_bytes(32))]);
    expect($hasher->hash(TipoDocumento::Rut, '12345678-5'))->not->toBe($antes);
});

test('el buscador tiene rate limit', function () {
    $this->actingAs($this->ejecutivo);
    $componente = Livewire::test(Buscador::class)->set('por', 'hijo');

    foreach (range(1, Buscador::MAX_POR_MINUTO) as $i) {
        $componente->set('q', 'busqueda '.$i);
    }

    $componente->set('q', 'una más')->assertSee('Demasiadas búsquedas');
});

test('si cambia la versión de la política se pide aceptarla de nuevo', function () {
    $user = apoderadoConCuenta();
    app(Parametros::class)->set('version_politica_vigente', 'v2');

    $this->actingAs($user)->get(route('mi-familia'))->assertRedirect(route('consentimiento'));

    Livewire::actingAs($user)->test(Consentimiento::class)
        ->set('acepta', true)
        ->call('aceptar')
        ->assertRedirect(route('inicio'));

    $this->actingAs($user)->get(route('mi-familia'))->assertOk();
});

test('el apoderado autorregistrado sin verificar su correo no entra a su familia', function () {
    $user = apoderadoConCuenta();
    $user->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($user)->get(route('mi-familia'))->assertRedirect(route('verification.notice'));
});
