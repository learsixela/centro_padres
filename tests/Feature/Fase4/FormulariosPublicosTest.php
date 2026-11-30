<?php

use App\Enums\EstadoApoderado;
use App\Enums\EstadoPago;
use App\Enums\MedioPago;
use App\Livewire\Publico\ConsultarCuota;
use App\Livewire\Publico\InformarTransferencia;
use App\Mail\EstadoCuota;
use App\Models\Cuota;
use App\Models\Pago;
use App\Models\User;
use App\Services\PagoService;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    $this->rut = rutFicticio();
    $this->apoderado = crearFamilia(['documento' => $this->rut, 'email' => 'familia@example.com', 'nombre' => 'Nombre Privado Ficticio']);
    $this->cuota = Cuota::where('grupo_familiar_id', $this->apoderado->gruposIds()->first())->sole();
});

function informar(array $datos): Testable
{
    $componente = Livewire::test(InformarTransferencia::class);
    foreach (array_merge([
        'email' => 'familia@example.com',
        'fecha' => now()->toDateString(),
        'monto' => '12000',
        'nro_operacion' => 'OP-'.random_int(1000, 9999),
        'acepta_politica' => true,
    ], $datos) as $campo => $valor) {
        $componente->set($campo, $valor);
    }

    return $componente->call('informar');
}

test('el formulario público informa una transferencia por confirmar sin login', function () {
    informar(['documento' => $this->rut, 'nro_operacion' => 'OP-123'])
        ->assertHasNoErrors()
        ->assertSet('enviado', true)
        ->assertSee('Recibimos la información')
        ->assertDontSee('Nombre Privado')
        ->assertDontSee($this->cuota->grupoFamiliar->codigo);

    $pago = Pago::sole();
    expect($pago->estado)->toBe(EstadoPago::PorConfirmar)
        ->and($pago->cuota_id)->toBe($this->cuota->id)
        ->and($pago->informado_por)->toBeNull()
        ->and($pago->nro_comprobante)->toBe('OP-123');

    $this->assertGuest();
});

test('si el apoderado tiene RUT registrado debe coincidir; la respuesta es la misma', function () {
    $conRutErroneo = informar(['documento' => rutFicticio()]);
    $sinRut = informar(['documento' => '']);
    $correoDesconocido = informar(['email' => 'nadie@example.com', 'documento' => $this->rut]);

    foreach ([$conRutErroneo, $sinRut, $correoDesconocido] as $respuesta) {
        $respuesta->assertHasNoErrors()->assertSee('Recibimos la información');
    }

    expect(Pago::count())->toBe(0);
});

test('un apoderado importado (sin RUT) se identifica solo con su correo', function () {
    $importado = crearFamilia(['email' => 'importado@example.com']);
    $importado->update(['estado' => EstadoApoderado::Importado, 'documento_cifrado' => null, 'documento_hash' => null]);

    informar(['email' => ' Importado@Example.com', 'documento' => ''])->assertHasNoErrors();

    expect(Pago::sole()->cuota->grupo_familiar_id)->toBe($importado->gruposIds()->first());
});

test('un n.° de operación repetido no revela nada y no duplica', function () {
    informar(['documento' => $this->rut, 'nro_operacion' => 'OP-REP']);
    informar(['documento' => $this->rut, 'nro_operacion' => 'OP-REP'])->assertSee('Recibimos la información');

    expect(Pago::count())->toBe(1);
});

test('el formulario público tiene rate limit', function () {
    foreach (range(1, 5) as $i) {
        informar(['documento' => $this->rut]);
    }

    informar(['documento' => $this->rut])->assertHasErrors('email')->assertSet('enviado', false);
});

test('valida monto entero positivo, fecha no futura y consentimiento', function () {
    informar(['monto' => '12000.5', 'fecha' => now()->addDay()->toDateString(), 'acepta_politica' => false])
        ->assertHasErrors(['monto', 'fecha', 'acepta_politica']);
});

test('consultar mi cuota envía el estado y los recibos solo al correo registrado', function () {
    $ejecutivo = User::factory()->ejecutivo()->create();
    app(PagoService::class)->registrar($this->cuota, 5000, MedioPago::Efectivo, now(), null, $ejecutivo);
    Mail::fake(); // descarta el recibo del pago

    Livewire::test(ConsultarCuota::class)
        ->set('email', 'familia@example.com')
        ->set('documento', $this->rut)
        ->call('consultar')
        ->assertSet('enviado', true)
        ->assertDontSee('Pago parcial')
        ->assertDontSee('5.000');

    Mail::assertQueued(EstadoCuota::class, function (EstadoCuota $mail) {
        $html = $mail->render();

        return $mail->hasTo('familia@example.com')
            && str_contains($html, 'Pago parcial')
            && str_contains($html, '$7.000')
            && count($mail->attachments()) === 1
            && ! str_contains($html, $this->rut);
    });
});

test('consultar con correo desconocido responde igual y no envía nada', function () {
    Livewire::test(ConsultarCuota::class)
        ->set('email', 'desconocido@example.com')
        ->call('consultar')
        ->assertSet('enviado', true);

    Mail::assertNothingQueued();
});

test('consultar la cuota envía como máximo un correo cada 10 minutos por dirección', function () {
    foreach (range(1, 3) as $i) {
        Livewire::test(ConsultarCuota::class)->set('email', 'familia@example.com')->set('documento', $this->rut)->call('consultar');
    }

    Mail::assertQueuedCount(1);
});
