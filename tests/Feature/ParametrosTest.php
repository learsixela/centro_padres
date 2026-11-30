<?php

use App\Livewire\Admin\Parametros as ParametrosComponente;
use App\Models\AnioEscolar;
use App\Models\Nivel;
use App\Models\User;
use App\Services\AnioEscolarService;
use App\Services\Parametros;
use Livewire\Livewire;

beforeEach(fn () => sembrarBase());

test('los niveles se siembran con códigos, nombres y orden fijos', function () {
    expect(Nivel::count())->toBe(14)
        ->and(Nivel::orderBy('orden')->pluck('codigo')->all())
        ->toBe(['PK', 'K', '1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12']);

    expect(Nivel::porCodigo('PK')->nombre)->toBe('Prekínder')
        ->and(Nivel::porCodigo('9')->nombre)->toBe('1° medio')
        ->and(Nivel::porCodigo('12')->nombre)->toBe('4° medio');
});

test('la proyección de nivel avanza uno y 4° medio egresa', function () {
    expect(Nivel::porCodigo('PK')->siguiente()->codigo)->toBe('K')
        ->and(Nivel::porCodigo('K')->siguiente()->codigo)->toBe('1')
        ->and(Nivel::porCodigo('8')->siguiente()->codigo)->toBe('9')
        ->and(Nivel::porCodigo('12')->siguiente())->toBeNull();
});

test('los seeders son idempotentes', function () {
    sembrarBase();

    expect(Nivel::count())->toBe(14)
        ->and(AnioEscolar::count())->toBe(2)
        ->and(AnioEscolar::where('activo', true)->count())->toBe(1);
});

test('2027 es el año activo con cuota de $12.000', function () {
    $anio = AnioEscolar::activo();

    expect($anio->anio)->toBe(2027)
        ->and($anio->monto_cuota)->toBe(12000)
        ->and($anio->abre_compra_libros)->toBeFalse();
});

test('los parámetros tienen valores por defecto', function () {
    $p = app(Parametros::class);

    expect($p->entero('retencion_anios'))->toBe(5)
        ->and($p->get('version_politica_vigente'))->toBe('v1')
        ->and($p->entero('plazo_respuesta_derechos_dias'))->toBe(30);
});

test('no se aceptan parámetros desconocidos', function () {
    app(Parametros::class)->set('no_existe', 'x');
})->throws(InvalidArgumentException::class);

test('solo puede haber un año activo', function () {
    $anio2026 = AnioEscolar::where('anio', 2026)->first();

    app(AnioEscolarService::class)->activar($anio2026);

    expect(AnioEscolar::where('activo', true)->pluck('anio')->all())->toBe([2026]);
});

test('el administrador edita parámetros, monto de la cuota y apertura de libros', function () {
    $this->actingAs(User::factory()->administrador()->conDosFactores()->create());
    $anio = AnioEscolar::activo();

    Livewire::test(ParametrosComponente::class)
        ->set('valores.retencion_anios', 6)
        ->set('valores.transferencia_banco', 'Banco Ficticio')
        ->call('guardarParametros')
        ->assertHasNoErrors()
        ->set("anios.{$anio->id}.monto_cuota", 13000)
        ->set("anios.{$anio->id}.abre_compra_libros", true)
        ->call('guardarAnio', $anio->id)
        ->assertHasNoErrors();

    expect(app(Parametros::class)->entero('retencion_anios'))->toBe(6)
        ->and(app(Parametros::class)->get('transferencia_banco'))->toBe('Banco Ficticio')
        ->and($anio->fresh()->monto_cuota)->toBe(13000)
        ->and($anio->fresh()->abre_compra_libros)->toBeTrue();
});

test('el monto de la cuota debe ser un entero positivo', function ($monto) {
    $this->actingAs(User::factory()->administrador()->conDosFactores()->create());
    $anio = AnioEscolar::activo();

    Livewire::test(ParametrosComponente::class)
        ->set("anios.{$anio->id}.monto_cuota", $monto)
        ->call('guardarAnio', $anio->id)
        ->assertHasErrors("anios.{$anio->id}.monto_cuota");

    expect($anio->fresh()->monto_cuota)->toBe(12000);
})->with([0, -5, '12000.5', 'abc']);

test('la versión de política debe tener formato vN', function () {
    $this->actingAs(User::factory()->administrador()->conDosFactores()->create());

    Livewire::test(ParametrosComponente::class)
        ->set('valores.version_politica_vigente', 'nueva')
        ->call('guardarParametros')
        ->assertHasErrors('valores.version_politica_vigente');
});

test('el administrador crea y activa un año escolar', function () {
    $this->actingAs(User::factory()->administrador()->conDosFactores()->create());

    Livewire::test(ParametrosComponente::class)
        ->set('nuevoAnio', 2028)
        ->set('nuevoMonto', 13000)
        ->call('crearAnio')
        ->assertHasNoErrors();

    $nuevo = AnioEscolar::where('anio', 2028)->sole();

    Livewire::test(ParametrosComponente::class)->call('activarAnio', $nuevo->id);

    expect(AnioEscolar::activo()->anio)->toBe(2028);
});

test('un ejecutivo no puede usar el componente de parámetros', function () {
    $this->actingAs(User::factory()->ejecutivo()->conDosFactores()->create());

    Livewire::test(ParametrosComponente::class)->assertForbidden();
});
