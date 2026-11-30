<?php

use App\Enums\EstadoApoderado;
use App\Enums\EstadoCuota;
use App\Enums\EstadoPago;
use App\Enums\MedioPago;
use App\Livewire\Panel\CuotaGrupo;
use App\Livewire\Panel\Transferencias;
use App\Mail\ReciboPago;
use App\Mail\TransferenciaRechazada;
use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\User;
use App\Services\CuotaService;
use App\Services\DevolucionService;
use App\Services\Pagos\PagoException;
use App\Services\PagoService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
    $this->admin = User::factory()->administrador()->conDosFactores()->create();
    $this->apoderado = crearFamilia(['email' => 'familia@example.com']);
    $this->cuota = Cuota::where('grupo_familiar_id', $this->apoderado->gruposIds()->first())->sole();
    $this->pagos = app(PagoService::class);
    $this->servicio = app(CuotaService::class);
});

function pagar(int $monto, MedioPago $medio = MedioPago::Efectivo, ?string $comprobante = null): Pago
{
    return test()->pagos->registrar(test()->cuota, $monto, $medio, now(), $comprobante, test()->ejecutivo);
}

test('recálculo: solo cuentan los confirmados no anulados, menos devoluciones', function () {
    // Abono parcial en efectivo.
    $efectivo = pagar(5000);
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Parcial)
        ->and($this->servicio->totalPagado($this->cuota))->toBe(5000);

    // Transferencia informada: no cuenta mientras está por confirmar.
    $transferencia = $this->pagos->informarTransferencia($this->cuota, 7000, now(), 'OP-1');
    expect($transferencia->estado)->toBe(EstadoPago::PorConfirmar)
        ->and($this->servicio->totalPagado($this->cuota))->toBe(5000)
        ->and($this->cuota->fresh()->estado)->toBe(EstadoCuota::Parcial);

    // Al confirmarla, la cuota queda pagada.
    $this->pagos->confirmar($transferencia, $this->ejecutivo);
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Pagada)
        ->and($this->servicio->totalPagado($this->cuota))->toBe(12000);

    // Anular el efectivo la devuelve a parcial.
    $this->pagos->anular($efectivo, $this->admin, 'Billete falso');
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Parcial)
        ->and($this->servicio->totalPagado($this->cuota))->toBe(7000);

    // Una devolución resta del total.
    app(DevolucionService::class)->registrar($this->cuota, $transferencia->fresh(), 7000, MedioPago::Transferencia, now(), 'Retiro del alumno', $this->ejecutivo);
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Pendiente)
        ->and($this->servicio->totalPagado($this->cuota))->toBe(0);
});

test('una transferencia rechazada no cuenta y avisa a los apoderados', function () {
    $t = $this->pagos->informarTransferencia($this->cuota, 12000, now(), 'OP-RECH');
    $this->pagos->rechazar($t, $this->ejecutivo, 'No aparece en la cartola');

    expect($t->fresh()->estado)->toBe(EstadoPago::Rechazado)
        ->and($this->cuota->fresh()->estado)->toBe(EstadoCuota::Pendiente);

    Mail::assertQueued(TransferenciaRechazada::class, fn ($m) => $m->hasTo('familia@example.com'));
});

test('reinformar un n.° de operación rechazado reabre el mismo pago', function () {
    $t = $this->pagos->informarTransferencia($this->cuota, 1200, now(), 'op 77');
    $this->pagos->rechazar($t, $this->ejecutivo, 'Monto mal digitado');

    $reabierto = $this->pagos->informarTransferencia($this->cuota, 12000, now(), 'OP77');

    expect($reabierto->id)->toBe($t->id)
        ->and($reabierto->estado)->toBe(EstadoPago::PorConfirmar)
        ->and($reabierto->monto)->toBe(12000)
        ->and(Pago::count())->toBe(1);
});

test('no se aceptan transferencias ni vouchers duplicados', function () {
    $this->pagos->informarTransferencia($this->cuota, 1000, now(), 'OP-DUP');

    expect(fn () => $this->pagos->informarTransferencia($this->cuota, 1000, now(), 'op-dup'))->toThrow(PagoException::class)
        ->and(fn () => pagar(1000, MedioPago::Transferencia, 'OP-DUP'))->toThrow(PagoException::class);

    pagar(1000, MedioPago::PosDebito, 'V-1');
    expect(fn () => pagar(1000, MedioPago::PosDebito, 'V-1'))->toThrow(PagoException::class);
});

test('POS exige voucher y transferencia exige n.° de operación; efectivo no guarda comprobante', function () {
    expect(fn () => pagar(1000, MedioPago::PosCredito))->toThrow(PagoException::class, 'voucher')
        ->and(fn () => pagar(1000, MedioPago::Transferencia))->toThrow(PagoException::class);

    expect(pagar(1000, MedioPago::Efectivo, 'X')->nro_comprobante)->toBeNull();
});

test('un abono no puede dejar el total por sobre el monto de la cuota', function () {
    pagar(10000);

    expect(fn () => pagar(3000))->toThrow(PagoException::class, 'saldo');

    $t = $this->pagos->informarTransferencia($this->cuota, 5000, now(), 'OP-EXC');
    expect(fn () => $this->pagos->confirmar($t, $this->ejecutivo))->toThrow(PagoException::class);
    expect($t->fresh()->estado)->toBe(EstadoPago::PorConfirmar);
});

test('regla 11: no se confirman pagos de un grupo sin apoderado validado', function () {
    $this->apoderado->update(['estado' => EstadoApoderado::PendienteValidacion]);

    // Puede informar la transferencia…
    $t = $this->pagos->informarTransferencia($this->cuota, 12000, now(), 'OP-PEND');

    // …pero no se confirma hasta validarlo.
    expect(fn () => $this->pagos->confirmar($t, $this->ejecutivo))->toThrow(PagoException::class, 'validado')
        ->and(fn () => pagar(1000))->toThrow(PagoException::class);

    $this->apoderado->update(['estado' => EstadoApoderado::Activo]);
    $this->pagos->confirmar($t, $this->ejecutivo);
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Pagada);
});

test('el pago confirmado envía el recibo PDF al correo del apoderado, sin RUT ni teléfono', function () {
    $pago = pagar(12000);

    Mail::assertQueued(ReciboPago::class, function (ReciboPago $mail) use ($pago) {
        $html = $mail->render();
        $adjuntos = $mail->attachments();

        return $mail->hasTo('familia@example.com')
            && $mail->pagoId === $pago->id
            && count($adjuntos) === 1
            && ! str_contains($html, '911112222')
            && ! str_contains($html, explode('-', $this->apoderado->documento_cifrado)[0]);
    });
});

test('el recibo PDF se genera y lo descarga solo el personal', function () {
    $pago = pagar(12000);

    $respuesta = $this->actingAs($this->ejecutivo)->get(route('panel.recibo', $pago))->assertOk();
    expect($respuesta->headers->get('content-type'))->toBe('application/pdf')
        ->and(substr($respuesta->getContent(), 0, 4))->toBe('%PDF');

    auth()->logout();
    $this->get(route('panel.recibo', $pago))->assertRedirect(route('login'));
});

test('regla 4: un ejecutivo no puede anular pagos; el administrador sí, con motivo y auditoría', function () {
    $pago = pagar(12000);

    expect($this->ejecutivo->can('anular', $pago))->toBeFalse()
        ->and($this->admin->can('anular', $pago))->toBeTrue();

    $grupo = $this->cuota->grupo_familiar_id;
    Livewire::actingAs($this->ejecutivo)->test(CuotaGrupo::class, ['grupoId' => $grupo])
        ->call('pedir', 'anular', $pago->id)
        ->set('motivo', 'Intento de anulación')
        ->call('ejecutar')
        ->assertForbidden();

    expect($pago->fresh()->estaAnulado())->toBeFalse();

    Livewire::actingAs($this->admin)->test(CuotaGrupo::class, ['grupoId' => $grupo])
        ->call('pedir', 'anular', $pago->id)
        ->set('motivo', 'Pago duplicado')
        ->call('ejecutar')
        ->assertHasNoErrors();

    $pago->refresh();
    expect($pago->estaAnulado())->toBeTrue()
        ->and($pago->anulado_por)->toBe($this->admin->id)
        ->and($pago->motivo_anulacion)->toBe('Pago duplicado')
        ->and(Pago::count())->toBe(1)
        ->and(Auditoria::where('accion', 'anular_pago')->where('entidad_id', $pago->id)->exists())->toBeTrue();
});

test('los pagos nunca se borran', function () {
    pagar(1000)->delete();
})->throws(LogicException::class);

test('el ejecutivo registra un pago desde la ficha', function () {
    Livewire::actingAs($this->ejecutivo)->test(CuotaGrupo::class, ['grupoId' => $this->cuota->grupo_familiar_id])
        ->set('medio', 'pos_debito')
        ->set('monto', '12000')
        ->set('comprobante', '')
        ->call('registrar')
        ->assertHasErrors('comprobante')
        ->set('comprobante', 'VOUCHER-123')
        ->call('registrar')
        ->assertHasNoErrors();

    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Pagada)
        ->and(Pago::sole()->informado_por)->toBe($this->ejecutivo->id);
});

test('la bandeja de transferencias confirma y rechaza con motivo', function () {
    $a = $this->pagos->informarTransferencia($this->cuota, 6000, now(), 'OP-A');
    $b = $this->pagos->informarTransferencia($this->cuota, 6000, now(), 'OP-B');

    Livewire::actingAs($this->ejecutivo)->test(Transferencias::class)
        ->assertSee('OP-A')->assertSee('OP-B')
        ->call('confirmar', $a->id)
        ->set('rechazando', $b->id)
        ->set('motivo', '')
        ->call('rechazar')
        ->assertHasErrors('motivo')
        ->set('motivo', 'No está en la cartola')
        ->call('rechazar')
        ->assertHasNoErrors();

    expect($a->fresh()->estado)->toBe(EstadoPago::Confirmado)
        ->and($a->fresh()->confirmado_por)->toBe($this->ejecutivo->id)
        ->and($b->fresh()->estado)->toBe(EstadoPago::Rechazado)
        ->and($this->cuota->fresh()->estado)->toBe(EstadoCuota::Parcial);
});

test('solo el administrador marca una cuota exenta, con motivo, y no se recalcula', function () {
    expect($this->ejecutivo->can('exentar', $this->cuota))->toBeFalse();

    Livewire::actingAs($this->admin)->test(CuotaGrupo::class, ['grupoId' => $this->cuota->grupo_familiar_id])
        ->call('pedir', 'exentar')
        ->set('motivo', 'Beca del Centro de Padres')
        ->call('ejecutar')
        ->assertHasNoErrors();

    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Exenta)
        ->and($this->cuota->fresh()->motivo_exencion)->toBe('Beca del Centro de Padres');

    $this->servicio->recalcular($this->cuota);
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Exenta);

    expect(fn () => pagar(1000))->toThrow(PagoException::class, 'exenta');
});

test('una devolución no puede superar lo pagado', function () {
    $pago = pagar(5000);

    expect(fn () => app(DevolucionService::class)->registrar($this->cuota, $pago, 6000, MedioPago::Efectivo, now(), 'Error', $this->ejecutivo))
        ->toThrow(PagoException::class);
});
