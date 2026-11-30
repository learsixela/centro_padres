<?php

use App\Enums\MedioPago;
use App\Livewire\Panel\Cuadre;
use App\Models\Cuota;
use App\Models\User;
use App\Services\CuadreService;
use App\Services\DevolucionService;
use App\Services\PagoService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
});

test('el cuadre totaliza por medio y por usuario, descuenta anulados y devoluciones en efectivo', function () {
    $ana = User::factory()->ejecutivo()->conDosFactores()->create(['name' => 'Ana Ejecutiva']);
    $beto = User::factory()->ejecutivo()->create(['name' => 'Beto Ejecutivo']);
    $admin = User::factory()->administrador()->create();
    $pagos = app(PagoService::class);
    $cuota = fn () => Cuota::where('grupo_familiar_id', crearFamilia()->gruposIds()->first())->sole();

    [$c1, $c2, $c3, $c4] = [$cuota(), $cuota(), $cuota(), $cuota()];

    $efectivo = $pagos->registrar($c1, 12000, MedioPago::Efectivo, now(), null, $ana);
    $pagos->registrar($c2, 12000, MedioPago::PosDebito, now(), 'V1', $ana);
    $t = $pagos->informarTransferencia($c3, 12000, now(), 'OP-9');
    $pagos->confirmar($t, $beto);
    $anulado = $pagos->registrar($c4, 5000, MedioPago::Efectivo, now(), null, $beto);
    $pagos->anular($anulado, $admin, 'Error de registro');
    app(DevolucionService::class)->registrar($c1, $efectivo, 2000, MedioPago::Efectivo, now(), 'Ajuste', $ana);

    // Un pago de ayer no entra al cuadre de hoy.
    $this->travel(-1)->days();
    $c5 = $cuota();
    $pagos->registrar($c5, 12000, MedioPago::Efectivo, now(), null, $ana);
    $this->travelBack();

    $datos = app(CuadreService::class)->calcular(now(), now());

    expect($datos['total'])->toBe(36000)
        ->and($datos['cantidad'])->toBe(3)
        ->and($datos['por_medio']['efectivo']['total'])->toBe(12000)
        ->and($datos['por_medio']['pos_debito']['total'])->toBe(12000)
        ->and($datos['por_medio']['transferencia']['total'])->toBe(12000)
        ->and($datos['anulados'])->toBe(['cantidad' => 1, 'total' => 5000])
        ->and($datos['devoluciones']['efectivo'])->toBe(2000)
        ->and($datos['efectivo_neto'])->toBe(10000);

    $porUsuario = collect($datos['por_usuario'])->keyBy('usuario');
    expect($porUsuario['Ana Ejecutiva']['total'])->toBe(24000)
        ->and($porUsuario['Beto Ejecutivo']['total'])->toBe(12000);

    Livewire::actingAs($ana)->test(Cuadre::class)
        ->assertSee('$36.000')
        ->assertSee('Ana Ejecutiva')
        ->assertSee('$10.000');
});
