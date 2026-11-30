<?php

use App\Enums\EstadoCuota;
use App\Enums\MedioPago;
use App\Livewire\Panel\CuotaGrupo;
use App\Livewire\Panel\FichaGrupo;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Models\User;
use App\Services\CuotaService;
use App\Services\DevolucionService;
use App\Services\PagoService;
use App\Services\UnionGrupoService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
    $madre = crearFamilia(['nombre' => 'Madre Ficticia'], ['Hijo Común']);
    $padre = crearFamilia(['nombre' => 'Padre Ficticio'], ['Hijo Común (padre)']);
    $this->destino = GrupoFamiliar::find($madre->gruposIds()->first());
    $this->origen = GrupoFamiliar::find($padre->gruposIds()->first());
    $this->cuotaDestino = Cuota::where('grupo_familiar_id', $this->destino->id)->sole();
    $this->cuotaOrigen = Cuota::where('grupo_familiar_id', $this->origen->id)->sole();

    // Ambos padres pagaron la cuota completa.
    $pagos = app(PagoService::class);
    $pagos->registrar($this->cuotaDestino, 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $pagos->registrar($this->cuotaOrigen, 12000, MedioPago::Transferencia, now(), 'OP-PADRE', $this->ejecutivo);
});

test('§14: unir grupos con pago doble muestra el exceso, exige devolución y deja la cuota en $12.000 netos', function () {
    $this->actingAs($this->ejecutivo);

    Livewire::test(FichaGrupo::class, ['grupo' => $this->destino->id])
        ->call('pedirMotivo', 'unir')
        ->set('codigoOrigen', $this->origen->codigo)
        ->set('motivo', 'Padres separados pagaron ambos')
        ->call('confirmar')
        ->assertHasNoErrors()
        ->assertSee('exceso pagado de $12.000');

    $servicio = app(CuotaService::class);
    $cuota = $this->cuotaDestino->fresh();

    // Los pagos del origen pasaron a la cuota del destino.
    expect(Pago::where('cuota_id', $cuota->id)->count())->toBe(2)
        ->and(Pago::where('cuota_id', $this->cuotaOrigen->id)->count())->toBe(0)
        ->and($servicio->totalPagado($cuota))->toBe(24000)
        ->and($servicio->exceso($cuota))->toBe(12000)
        ->and($cuota->estado)->toBe(EstadoCuota::Pagada)
        ->and($this->cuotaOrigen->fresh()->estado)->toBe(EstadoCuota::Pendiente);

    // La ficha sigue exigiendo la devolución mientras haya exceso.
    Livewire::test(CuotaGrupo::class, ['grupoId' => $this->destino->id])
        ->assertSee('exceso pagado')
        ->call('pedir', 'devolver', Pago::where('nro_comprobante', 'OP-PADRE')->value('id'))
        ->assertSet('montoDevolucion', '12000')
        ->set('motivo', 'Devolución al padre por pago doble')
        ->call('ejecutar')
        ->assertHasNoErrors()
        ->assertDontSee('exceso pagado');

    expect($servicio->totalPagado($cuota))->toBe(12000)
        ->and($servicio->exceso($cuota))->toBe(0)
        ->and($cuota->fresh()->estado)->toBe(EstadoCuota::Pagada);
});

test('una devolución mayor al exceso deja la cuota en parcial', function () {
    $this->actingAs($this->ejecutivo);
    app(UnionGrupoService::class)->unir($this->destino, $this->origen, 'Padres separados');

    $pago = Pago::where('nro_comprobante', 'OP-PADRE')->sole();
    app(DevolucionService::class)->registrar($this->cuotaDestino, $pago, 12000, MedioPago::Transferencia, now(), 'Devolución', $this->ejecutivo);
    $otro = Pago::where('medio', MedioPago::Efectivo)->sole();
    app(DevolucionService::class)->registrar($this->cuotaDestino, $otro, 2000, MedioPago::Efectivo, now(), 'Devolución extra por error', $this->ejecutivo);

    expect($this->cuotaDestino->fresh()->estado)->toBe(EstadoCuota::Parcial);
});
