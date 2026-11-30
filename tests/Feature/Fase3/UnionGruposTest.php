<?php

use App\Livewire\Panel\FichaGrupo;
use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\CuotaService;
use App\Services\UnionGrupoService;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
    $this->madre = crearFamilia(['nombre' => 'Madre Ficticia'], ['Hijo Común']);
    $this->padre = crearFamilia(['nombre' => 'Padre Ficticio'], ['Hijo Común (registro del padre)']);
    $this->destino = GrupoFamiliar::find($this->madre->gruposIds()->first());
    $this->origen = GrupoFamiliar::find($this->padre->gruposIds()->first());
});

test('regla 9: los hijos y vínculos pasan al destino y el origen queda soft-deleted', function () {
    $this->actingAs($this->ejecutivo);

    $resultado = app(UnionGrupoService::class)->unir($this->destino, $this->origen, 'Padres separados, mismo hijo');

    expect($resultado['hijos_movidos'])->toBe(1)
        ->and(Hijo::where('grupo_familiar_id', $this->destino->id)->count())->toBe(2)
        ->and(Hijo::where('grupo_familiar_id', $this->origen->id)->count())->toBe(0);

    $this->origen->refresh();
    expect($this->origen->trashed())->toBeTrue()
        ->and($this->origen->delete_reason)->toContain($this->destino->codigo)
        ->and($this->origen->deleted_by)->toBe($this->ejecutivo->id);

    // Ambos apoderados ven ahora el mismo grupo.
    expect($this->padre->gruposIds()->all())->toBe([$this->destino->id])
        ->and($this->madre->gruposIds()->all())->toBe([$this->destino->id]);

    // Sigue habiendo una sola cuota vigente para el destino.
    expect(Cuota::where('grupo_familiar_id', $this->destino->id)->count())->toBe(1);

    $registro = Auditoria::where('accion', 'unir_grupos')->sole();
    expect($registro->entidad_id)->toBe($this->destino->id)
        ->and($registro->cambios['grupo_origen_id'])->toBe($this->origen->id)
        ->and($registro->user_id)->toBe($this->ejecutivo->id);
});

test('si el destino no tenía cuota del año, la del origen se traspasa', function () {
    Cuota::where('grupo_familiar_id', $this->destino->id)->delete();

    $resultado = app(UnionGrupoService::class)->unir($this->destino, $this->origen, 'Unión de prueba');

    expect($resultado['cuotas_movidas'])->toBe(1)
        ->and(Cuota::where('grupo_familiar_id', $this->destino->id)->count())->toBe(1);
});

test('no se puede unir un grupo consigo mismo ni sin motivo', function () {
    expect(fn () => app(UnionGrupoService::class)->unir($this->destino, $this->destino, 'x'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => app(UnionGrupoService::class)->unir($this->destino, $this->origen, '  '))->toThrow(InvalidArgumentException::class);

    expect($this->origen->fresh()->trashed())->toBeFalse();
});

test('la unión es atómica: si falla, no queda nada a medias', function () {
    $servicio = new class(app(AuditoriaService::class), app(CuotaService::class)) extends UnionGrupoService
    {
        protected function reasignarPagos(Cuota $origen, Cuota $destino): int
        {
            throw new RuntimeException('falla simulada');
        }
    };

    expect(fn () => $servicio->unir($this->destino, $this->origen, 'Prueba de rollback'))->toThrow(RuntimeException::class);

    expect(Hijo::where('grupo_familiar_id', $this->origen->id)->count())->toBe(1)
        ->and($this->origen->fresh()->trashed())->toBeFalse();
});

test('el ejecutivo une grupos desde la ficha indicando código y motivo', function () {
    $this->actingAs($this->ejecutivo);

    Livewire::test(FichaGrupo::class, ['grupo' => $this->destino->id])
        ->call('pedirMotivo', 'unir')
        ->set('codigoOrigen', strtolower($this->origen->codigo))
        ->set('motivo', 'Padres separados')
        ->call('confirmar')
        ->assertHasNoErrors();

    expect($this->origen->fresh()->trashed())->toBeTrue();
});

test('la ficha informa un código de grupo inexistente', function () {
    $this->actingAs($this->ejecutivo);

    Livewire::test(FichaGrupo::class, ['grupo' => $this->destino->id])
        ->call('pedirMotivo', 'unir')
        ->set('codigoOrigen', 'GF-99999')
        ->set('motivo', 'Padres separados')
        ->call('confirmar')
        ->assertHasErrors('codigoOrigen');
});
