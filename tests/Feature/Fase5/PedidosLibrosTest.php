<?php

use App\Enums\Asignatura;
use App\Enums\EstadoCuota;
use App\Enums\EstadoPago;
use App\Enums\EstadoPedido;
use App\Enums\MedioPago;
use App\Livewire\Panel\Transferencias;
use App\Mail\PedidoLibrosCreado;
use App\Mail\PedidoLibrosPagado;
use App\Mail\ReciboPago;
use App\Models\AnioEscolar;
use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\LibroCatalogo;
use App\Models\Nivel;
use App\Models\Pago;
use App\Models\PedidoLibros;
use App\Models\User;
use App\Services\CuotaService;
use App\Services\Pagos\PagoException;
use App\Services\PagoService;
use App\Services\PedidoLibrosService;
use App\Services\Pedidos\PedidoException;
use App\Services\UnionGrupoService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    AnioEscolar::activo()->update(['abre_compra_libros' => true]);

    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
    $this->admin = User::factory()->administrador()->conDosFactores()->create();
    $apoderado = crearFamilia(['email' => 'familia@example.com'], [
        ['Hija Tercero Medio', '11'],
        ['Hijo Cuarto Medio', '12'],
        ['Hijo Kinder', 'K'],
        'Hijo Sin Nivel',
    ]);
    $this->grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $this->cuota = Cuota::where('grupo_familiar_id', $this->grupo->id)->sole();
    $this->pedidos = app(PedidoLibrosService::class);
    $this->hijo = fn (string $nombre) => Hijo::where('nombre', $nombre)->sole();
    $this->libro = fn (string $nivel, Asignatura $asignatura) => LibroCatalogo::query()
        ->where('nivel_id', Nivel::porCodigo($nivel)->id)->where('asignatura', $asignatura)->sole();
});

function pagarCuotaCompleta(): void
{
    app(PagoService::class)->registrar(test()->cuota, 12000, MedioPago::Efectivo, now(), null, test()->ejecutivo);
}

/** Pedido de lenguaje para la hija de 3° medio y ambos libros del hijo de kínder. */
function pedidoDePrueba(): PedidoLibros
{
    $t = test();

    return $t->pedidos->crear($t->grupo, [
        ($t->hijo)('Hija Tercero Medio')->id => [($t->libro)('11', Asignatura::Lenguaje)->id],
        ($t->hijo)('Hijo Kinder')->id => [($t->libro)('K', Asignatura::Matematicas)->id, ($t->libro)('K', Asignatura::Lenguaje)->id],
    ], $t->ejecutivo);
}

test('§7.6: el catálogo 2027 sembrado tiene los precios de la especificación', function () {
    $anio = AnioEscolar::where('anio', 2027)->sole();
    $precio = fn (string $nivel, Asignatura $a) => LibroCatalogo::query()
        ->where('anio_escolar_id', $anio->id)->where('nivel_id', Nivel::porCodigo($nivel)->id)->where('asignatura', $a)->value('precio');

    expect(LibroCatalogo::where('anio_escolar_id', $anio->id)->count())->toBe(25);

    foreach (['PK', 'K'] as $nivel) {
        expect($precio($nivel, Asignatura::Matematicas))->toBe(23070)
            ->and($precio($nivel, Asignatura::Lenguaje))->toBe(23070);
    }

    foreach (range(1, 10) as $nivel) {
        expect($precio((string) $nivel, Asignatura::Matematicas))->toBe(38020)
            ->and($precio((string) $nivel, Asignatura::Lenguaje))->toBe(38020);
    }

    expect($precio('11', Asignatura::Matematicas))->toBeNull()
        ->and($precio('11', Asignatura::Lenguaje))->toBe(28090)
        ->and(LibroCatalogo::where('nivel_id', Nivel::porCodigo('12')->id)->exists())->toBeFalse();
});

test('§14: la compra de libros está bloqueada si la cuota no está pagada', function () {
    expect($this->pedidos->bloqueoCompra($this->grupo))->toContain('cuota');
    expect(fn () => pedidoDePrueba())->toThrow(PedidoException::class);

    app(PagoService::class)->registrar($this->cuota, 5000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Parcial)
        ->and($this->pedidos->bloqueoCompra($this->grupo))->not->toBeNull();

    app(PagoService::class)->registrar($this->cuota, 7000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    expect($this->pedidos->bloqueoCompra($this->grupo))->toBeNull();
});

test('una cuota exenta habilita la compra', function () {
    app(CuotaService::class)->marcarExenta($this->cuota, 'Beca');

    expect($this->pedidos->bloqueoCompra($this->grupo))->toBeNull();
});

test('la compra está bloqueada si el año no abre la compra de libros', function () {
    pagarCuotaCompleta();
    AnioEscolar::activo()->update(['abre_compra_libros' => false]);

    expect($this->pedidos->bloqueoCompra($this->grupo))->toContain('cerrada')
        ->and(fn () => pedidoDePrueba())->toThrow(PedidoException::class);
});

test('§14: 4° medio no tiene libros, 3° medio solo lenguaje y sin nivel muestra "Nivel pendiente"', function () {
    $opciones = $this->pedidos->opciones($this->grupo)->keyBy(fn ($o) => $o['hijo']->nombre);

    expect($opciones['Hijo Cuarto Medio']['estado'])->toBe('sin_libros')
        ->and($opciones['Hijo Cuarto Medio']['libros'])->toHaveCount(0)
        ->and($opciones['Hija Tercero Medio']['libros']->pluck('asignatura')->all())->toBe([Asignatura::Lenguaje])
        ->and($opciones['Hijo Kinder']['libros'])->toHaveCount(2)
        ->and($opciones['Hijo Sin Nivel']['estado'])->toBe('nivel_pendiente');
});

test('crear un pedido copia el precio unitario y nace pendiente de pago', function () {
    pagarCuotaCompleta();
    $pedido = pedidoDePrueba();

    expect($pedido->estado)->toBe(EstadoPedido::PendientePago)
        ->and($pedido->total)->toBe(28090 + 23070 + 23070)
        ->and($pedido->items)->toHaveCount(3)
        ->and($pedido->creado_por)->toBe($this->ejecutivo->id);

    // Un cambio posterior de precio no altera el pedido.
    ($this->libro)('K', Asignatura::Lenguaje)->update(['precio' => 99999]);
    expect($pedido->fresh()->items->sum('precio_unitario'))->toBe(28090 + 23070 + 23070);

    Mail::assertQueued(PedidoLibrosCreado::class, fn ($m) => $m->hasTo('familia@example.com'));
});

test('no se aceptan libros de otro nivel, de 4° medio ni hijos de otro grupo', function () {
    pagarCuotaCompleta();
    $otro = crearFamilia([], [['Hijo Ajeno', '5']]);

    $casos = [
        [($this->hijo)('Hija Tercero Medio')->id => [($this->libro)('K', Asignatura::Lenguaje)->id]],
        [($this->hijo)('Hijo Cuarto Medio')->id => [($this->libro)('11', Asignatura::Lenguaje)->id]],
        [($this->hijo)('Hijo Ajeno')->id => [($this->libro)('5', Asignatura::Lenguaje)->id]],
        [($this->hijo)('Hijo Sin Nivel')->id => [($this->libro)('K', Asignatura::Lenguaje)->id]],
        [],
    ];

    foreach ($casos as $seleccion) {
        expect(fn () => $this->pedidos->crear($this->grupo, $seleccion, $this->ejecutivo))->toThrow(PedidoException::class);
    }

    expect(PedidoLibros::count())->toBe(0);
});

test('un mismo libro no se pide dos veces para el mismo hijo, salvo que el pedido se anule', function () {
    pagarCuotaCompleta();
    $pedido = pedidoDePrueba();

    $repetido = [($this->hijo)('Hijo Kinder')->id => [($this->libro)('K', Asignatura::Lenguaje)->id]];
    expect(fn () => $this->pedidos->crear($this->grupo, $repetido, $this->ejecutivo))->toThrow(PedidoException::class, 'ya');

    $this->pedidos->anular($pedido, $this->ejecutivo, 'Se equivocó de libros');
    expect($this->pedidos->crear($this->grupo, $repetido, $this->ejecutivo)->total)->toBe(23070);
});

test('el pedido pasa a pagado cuando los pagos confirmados cubren el total', function () {
    pagarCuotaCompleta();
    $pedido = pedidoDePrueba();
    $pagos = app(PagoService::class);

    // Abono parcial: sigue pendiente.
    $efectivo = $pagos->registrar($pedido, 30000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    expect($pedido->fresh()->estado)->toBe(EstadoPedido::PendientePago)
        ->and($this->pedidos->saldo($pedido))->toBe(74230 - 30000);

    // La transferencia no cuenta hasta confirmarla.
    $t = $pagos->informarTransferencia($pedido, 44230, now(), 'OP-LIBROS');
    expect($t->pedido_libros_id)->toBe($pedido->id)
        ->and($t->cuota_id)->toBeNull()
        ->and($pedido->fresh()->estado)->toBe(EstadoPedido::PendientePago);

    $pagos->confirmar($t, $this->ejecutivo);
    expect($pedido->fresh()->estado)->toBe(EstadoPedido::Pagado);
    Mail::assertQueued(PedidoLibrosPagado::class, fn ($m) => $m->hasTo('familia@example.com'));
    Mail::assertQueued(ReciboPago::class, fn ($m) => $m->pagoId === $t->id && str_contains($m->render(), 'Pedido de libros'));

    // No se puede pagar por sobre el total.
    expect(fn () => $pagos->registrar($pedido, 1, MedioPago::Efectivo, now(), null, $this->ejecutivo))->toThrow(PagoException::class, 'saldo');

    // Anular un pago lo devuelve a pendiente de pago.
    $pagos->anular($efectivo, $this->admin, 'Billete falso');
    expect($pedido->fresh()->estado)->toBe(EstadoPedido::PendientePago);

    // El pago de libros no toca la cuota.
    expect($this->cuota->fresh()->estado)->toBe(EstadoCuota::Pagada)
        ->and(app(CuotaService::class)->totalPagado($this->cuota))->toBe(12000);
});

test('el recibo PDF de un pago de libros se genera', function () {
    pagarCuotaCompleta();
    $pago = app(PagoService::class)->registrar(pedidoDePrueba(), 74230, MedioPago::PosDebito, now(), 'V-LIB', $this->ejecutivo);

    $respuesta = $this->actingAs($this->ejecutivo)->get(route('panel.recibo', $pago))->assertOk();
    expect(substr($respuesta->getContent(), 0, 4))->toBe('%PDF');
});

test('anular un pedido exige motivo, no puede tener pagos vigentes y queda auditado', function () {
    pagarCuotaCompleta();
    $pedido = pedidoDePrueba();
    $pago = app(PagoService::class)->registrar($pedido, 1000, MedioPago::Efectivo, now(), null, $this->ejecutivo);

    expect(fn () => $this->pedidos->anular($pedido, $this->ejecutivo, ' '))->toThrow(PedidoException::class)
        ->and(fn () => $this->pedidos->anular($pedido, $this->ejecutivo, 'Cambio de opinión'))->toThrow(PedidoException::class, 'pagos');

    app(PagoService::class)->anular($pago, $this->admin, 'Se devolvió en caja');
    $this->actingAs($this->ejecutivo);
    $this->pedidos->anular($pedido, $this->ejecutivo, 'Cambio de opinión');

    $pedido->refresh();
    expect($pedido->estado)->toBe(EstadoPedido::Anulado)
        ->and($pedido->motivo_anulacion)->toBe('Cambio de opinión')
        ->and($pedido->anulado_por)->toBe($this->ejecutivo->id)
        ->and(Auditoria::where('accion', 'anular_pedido')->where('entidad_id', $pedido->id)->exists())->toBeTrue();

    // A un pedido anulado no se le registran pagos.
    expect(fn () => app(PagoService::class)->registrar($pedido, 1000, MedioPago::Efectivo, now(), null, $this->ejecutivo))->toThrow(PagoException::class);
});

test('solo un pedido pagado se marca entregado', function () {
    pagarCuotaCompleta();
    $pedido = pedidoDePrueba();

    expect(fn () => $this->pedidos->entregar($pedido, $this->ejecutivo))->toThrow(PedidoException::class);

    app(PagoService::class)->registrar($pedido, 74230, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $this->pedidos->entregar($pedido->fresh(), $this->ejecutivo);

    expect($pedido->fresh()->estado)->toBe(EstadoPedido::Entregado)
        ->and($pedido->fresh()->entregado_por)->toBe($this->ejecutivo->id);
});

test('al unir grupos, los pedidos del origen pasan al destino', function () {
    pagarCuotaCompleta();
    $pedido = pedidoDePrueba();
    $otro = crearFamilia([], ['Otro Hijo']);
    $destino = GrupoFamiliar::find($otro->gruposIds()->first());

    $this->actingAs($this->ejecutivo);
    app(UnionGrupoService::class)->unir($destino, $this->grupo, 'Padres separados');

    expect($pedido->fresh()->grupo_familiar_id)->toBe($destino->id);
});

test('los pagos de libros aparecen en la bandeja de transferencias', function () {
    pagarCuotaCompleta();
    $pedido = pedidoDePrueba();
    app(PagoService::class)->informarTransferencia($pedido, 74230, now(), 'OP-BANDEJA');

    Livewire::actingAs($this->ejecutivo)->test(Transferencias::class)
        ->assertSee('OP-BANDEJA')
        ->assertSee('Libros');

    expect(Pago::where('estado', EstadoPago::PorConfirmar)->count())->toBe(1);
});
