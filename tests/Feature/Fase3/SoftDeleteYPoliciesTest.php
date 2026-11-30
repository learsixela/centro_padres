<?php

use App\Enums\TipoDocumento;
use App\Livewire\Panel\Buscador;
use App\Livewire\Panel\FichaGrupo;
use App\Livewire\Panel\Papelera;
use App\Models\Auditoria;
use App\Models\GrupoFamiliar;
use App\Models\User;
use App\Services\DocumentoHasher;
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

test('eliminar y restaurar un apoderado exige motivo y queda auditado', function () {
    $apoderado = crearFamilia();
    $grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $this->actingAs($this->ejecutivo);

    Livewire::test(FichaGrupo::class, ['grupo' => $grupo->id])
        ->call('pedirMotivo', 'apoderado', $apoderado->id)
        ->set('motivo', 'Ya no es apoderado')
        ->call('confirmar');

    expect($apoderado->fresh()->trashed())->toBeTrue();

    Livewire::test(Papelera::class)
        ->set('tipo', 'apoderados')
        ->assertSee($apoderado->nombre)
        ->set('restaurando', $apoderado->id)
        ->set('motivo', 'Eliminado por error')
        ->call('restaurar')
        ->assertHasNoErrors();

    expect($apoderado->fresh()->trashed())->toBeFalse()
        ->and($apoderado->fresh()->delete_reason)->toBeNull()
        ->and(Auditoria::where('accion', 'restaurar')->where('entidad', 'Apoderado')->value('cambios'))->toBe(['motivo' => 'Eliminado por error']);
});

test('policies: solo el personal accede a grupos, apoderados e hijos', function () {
    $apoderado = crearFamilia();
    $grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $hijo = $grupo->hijos()->first();

    expect($this->ejecutivo->can('view', $grupo))->toBeTrue()
        ->and($this->ejecutivo->can('update', $hijo))->toBeTrue()
        ->and($this->ejecutivo->can('view', $apoderado))->toBeTrue();

    $this->get(route('panel.grupo', $grupo))->assertRedirect(route('login'));
});

test('el personal sin 2FA no puede ver fichas', function () {
    $grupo = GrupoFamiliar::find(crearFamilia()->gruposIds()->first());

    $this->actingAs(User::factory()->ejecutivo()->create())
        ->get(route('panel.grupo', $grupo))
        ->assertRedirect(route('seguridad.dos-factores'));
});
