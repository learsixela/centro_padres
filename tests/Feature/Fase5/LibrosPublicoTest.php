<?php

use App\Enums\Asignatura;
use App\Enums\EstadoPago;
use App\Enums\MedioPago;
use App\Livewire\Publico\InformarTransferencia;
use App\Livewire\Publico\PedidoLibros as PedidoLibrosPublico;
use App\Livewire\Publico\SolicitarLibros;
use App\Mail\AccesoLibros;
use App\Mail\PedidoLibrosCreado;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\LibroCatalogo;
use App\Models\Nivel;
use App\Models\Pago;
use App\Models\PedidoLibros;
use App\Models\User;
use App\Services\PagoService;
use App\Services\PedidoLibrosService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    AnioEscolar::activo()->update(['abre_compra_libros' => true]);

    $this->rut = rutFicticio();
    $this->ejecutivo = User::factory()->ejecutivo()->create();
    $apoderado = crearFamilia(['documento' => $this->rut, 'email' => 'familia@example.com'], [
        ['Hija Tercero Medio', '11'],
        ['Hijo Cuarto Medio', '12'],
        'Hijo Sin Nivel',
    ]);
    $this->grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $this->cuota = Cuota::where('grupo_familiar_id', $this->grupo->id)->sole();
    $this->lenguaje11 = LibroCatalogo::where('nivel_id', Nivel::porCodigo('11')->id)->where('asignatura', Asignatura::Lenguaje)->sole();
});

function solicitarLibros(string $email = 'familia@example.com', ?string $documento = null)
{
    return Livewire::test(SolicitarLibros::class)
        ->set('email', $email)
        ->set('documento', $documento ?? test()->rut)
        ->call('solicitar');
}

function enlaceLibros(GrupoFamiliar $grupo, int $minutos = 60): string
{
    return URL::temporarySignedRoute('libros.pedido', now()->addMinutes($minutos), ['grupo' => $grupo->id]);
}

test('pedir libros envía el enlace solo al correo registrado y la pantalla no revela nada', function () {
    app(PagoService::class)->registrar($this->cuota, 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);

    solicitarLibros()
        ->assertHasNoErrors()
        ->assertSet('enviado', true)
        ->assertSee('Si los datos corresponden')
        ->assertDontSee($this->grupo->codigo)
        ->assertDontSee('Hija Tercero');

    Mail::assertQueued(AccesoLibros::class, function (AccesoLibros $mail) {
        $html = $mail->render();

        return $mail->hasTo('familia@example.com')
            && str_contains($html, 'signature=')
            && ! str_contains($html, $this->rut);
    });
});

test('con la cuota impaga, el correo explica el motivo y no trae enlace', function () {
    solicitarLibros()->assertSet('enviado', true);

    Mail::assertQueued(AccesoLibros::class, function (AccesoLibros $mail) {
        $html = $mail->render();

        return str_contains($html, 'cuota') && ! str_contains($html, 'signature=');
    });
});

test('un correo desconocido o un RUT que no coincide reciben la misma respuesta y nada se envía', function () {
    solicitarLibros('nadie@example.com')->assertSet('enviado', true)->assertSee('Si los datos corresponden');
    solicitarLibros('familia@example.com', rutFicticio())->assertSet('enviado', true);

    Mail::assertNothingQueued();
});

test('el formulario de libros tiene rate limit por IP y un correo cada 10 minutos por dirección', function () {
    foreach (range(1, 3) as $i) {
        solicitarLibros();
    }
    Mail::assertQueuedCount(1);

    solicitarLibros('x1@example.com');
    solicitarLibros('x2@example.com');
    solicitarLibros('x3@example.com')->assertHasErrors('email');
});

test('la página de pedido exige un enlace firmado y vigente', function () {
    $this->get(route('libros.pedido', ['grupo' => $this->grupo->id]))->assertForbidden();
    $this->get(enlaceLibros($this->grupo).'x')->assertForbidden();

    $vencido = enlaceLibros($this->grupo, 60);
    $this->travel(61)->minutes();
    $this->get($vencido)->assertForbidden();
});

test('con el enlace, el apoderado ve los libros de cada hijo y crea el pedido', function () {
    app(PagoService::class)->registrar($this->cuota, 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);

    $respuesta = $this->get(enlaceLibros($this->grupo))
        ->assertOk()
        ->assertSee('Hija Tercero Medio')
        ->assertSee('Lenguaje')
        ->assertSee('Nivel pendiente')
        ->assertSee('No compra libros')
        ->assertDontSee('911112222');

    // La página con datos del grupo no se guarda en cachés.
    expect($respuesta->headers->get('Cache-Control'))->toContain('no-store')->toContain('private');

    $hija = Hijo::where('nombre', 'Hija Tercero Medio')->sole();

    Livewire::test(PedidoLibrosPublico::class, ['grupo' => $this->grupo->id, 'expira' => now()->addHour()->timestamp])
        ->set("seleccion.{$hija->id}.{$this->lenguaje11->id}", true)
        ->call('confirmar')
        ->assertHasNoErrors()
        ->assertSee('Pedido P-')
        ->assertSee('$28.090');

    $pedido = PedidoLibros::sole();
    expect($pedido->total)->toBe(28090)
        ->and($pedido->creado_por)->toBeNull()
        ->and($pedido->grupo_familiar_id)->toBe($this->grupo->id);

    Mail::assertQueued(PedidoLibrosCreado::class);
});

test('la página de pedido no permite comprar si la cuota no está pagada', function () {
    $this->get(enlaceLibros($this->grupo))->assertOk()->assertSee('cuota');

    $hija = Hijo::where('nombre', 'Hija Tercero Medio')->sole();
    Livewire::test(PedidoLibrosPublico::class, ['grupo' => $this->grupo->id, 'expira' => now()->addHour()->timestamp])
        ->set("seleccion.{$hija->id}.{$this->lenguaje11->id}", true)
        ->call('confirmar');

    expect(PedidoLibros::count())->toBe(0);
});

test('un componente abierto con el enlace vencido ya no crea pedidos', function () {
    app(PagoService::class)->registrar($this->cuota, 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $hija = Hijo::where('nombre', 'Hija Tercero Medio')->sole();

    $componente = Livewire::test(PedidoLibrosPublico::class, ['grupo' => $this->grupo->id, 'expira' => now()->addMinutes(5)->timestamp]);
    $this->travel(6)->minutes();

    $componente->set("seleccion.{$hija->id}.{$this->lenguaje11->id}", true)->call('confirmar')->assertSee('venció');
    expect(PedidoLibros::count())->toBe(0);
});

test('informar transferencia con concepto libros la asigna al pedido pendiente del grupo', function () {
    app(PagoService::class)->registrar($this->cuota, 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $hija = Hijo::where('nombre', 'Hija Tercero Medio')->sole();
    $pedido = app(PedidoLibrosService::class)->crear($this->grupo, [$hija->id => [$this->lenguaje11->id]], null);

    Livewire::test(InformarTransferencia::class)
        ->set('concepto', 'libros')
        ->set('email', 'familia@example.com')
        ->set('documento', $this->rut)
        ->set('monto', '28090')
        ->set('nro_operacion', 'OP-LIB-1')
        ->set('acepta_politica', true)
        ->call('informar')
        ->assertHasNoErrors()
        ->assertSee('Recibimos la información');

    $pago = Pago::where('nro_comprobante', 'OP-LIB-1')->sole();
    expect($pago->pedido_libros_id)->toBe($pedido->id)
        ->and($pago->cuota_id)->toBeNull()
        ->and($pago->estado)->toBe(EstadoPago::PorConfirmar);
});
