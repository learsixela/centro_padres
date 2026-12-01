<?php

use App\Enums\Asignatura;
use App\Enums\EstadoPedido;
use App\Enums\MedioPago;
use App\Livewire\Admin\CatalogoLibros;
use App\Livewire\Admin\Cursos;
use App\Livewire\Panel\ConsolidadoLibros;
use App\Livewire\Panel\PedidosGrupo;
use App\Models\AnioEscolar;
use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\Curso;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\LibroCatalogo;
use App\Models\Nivel;
use App\Models\PedidoLibros;
use App\Models\User;
use App\Services\ConsolidadoLibrosService;
use App\Services\PagoService;
use App\Services\PedidoLibrosService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    AnioEscolar::activo()->update(['abre_compra_libros' => true]);

    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
    $this->admin = User::factory()->administrador()->conDosFactores()->create();
    $apoderado = crearFamilia(['email' => 'familia@example.com'], [['Hijo Quinto Uno', '5'], ['Hija Tercero Medio', '11']]);
    $this->grupo = GrupoFamiliar::find($apoderado->gruposIds()->first());
    $this->cuota = Cuota::where('grupo_familiar_id', $this->grupo->id)->sole();
    app(PagoService::class)->registrar($this->cuota, 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $this->libro = fn (string $nivel, Asignatura $a) => LibroCatalogo::query()
        ->where('nivel_id', Nivel::porCodigo($nivel)->id)->where('asignatura', $a)->sole();
});

test('el ejecutivo crea un pedido desde la ficha, registra el pago y lo entrega', function () {
    $hijo = Hijo::where('nombre', 'Hijo Quinto Uno')->sole();
    $mate = ($this->libro)('5', Asignatura::Matematicas);

    $componente = Livewire::actingAs($this->ejecutivo)->test(PedidosGrupo::class, ['grupoId' => $this->grupo->id])
        ->assertSee('Nuevo pedido')
        ->call('crearPedido')
        ->assertHasErrors('seleccion')
        ->set("seleccion.{$hijo->id}.{$mate->id}", true)
        ->call('crearPedido')
        ->assertHasNoErrors()
        ->assertSee('Pendiente de pago');

    $pedido = PedidoLibros::sole();
    expect($pedido->total)->toBe(38020)->and($pedido->creado_por)->toBe($this->ejecutivo->id);

    $componente->set('pagoPedidoId', $pedido->id)
        ->set('medio', 'pos_credito')
        ->set('monto', '38020')
        ->set('comprobante', 'V-777')
        ->call('registrarPago')
        ->assertHasNoErrors()
        ->assertSee('Pagado');

    $componente->call('entregar', $pedido->id)->assertSee('Entregado');
    expect($pedido->fresh()->estado)->toBe(EstadoPedido::Entregado);
});

test('la ficha no ofrece comprar libros si la cuota no está pagada', function () {
    $otro = crearFamilia([], [['Otro Hijo', '3']]);

    Livewire::actingAs($this->ejecutivo)->test(PedidosGrupo::class, ['grupoId' => $otro->gruposIds()->first()])
        ->assertDontSee('Nuevo pedido')
        ->assertSee('La cuota');
});

test('anular un pedido desde la ficha exige motivo', function () {
    $hijo = Hijo::where('nombre', 'Hijo Quinto Uno')->sole();
    $pedido = app(PedidoLibrosService::class)->crear($this->grupo, [$hijo->id => [($this->libro)('5', Asignatura::Lenguaje)->id]], $this->ejecutivo);

    Livewire::actingAs($this->ejecutivo)->test(PedidosGrupo::class, ['grupoId' => $this->grupo->id])
        ->call('pedirAnulacion', $pedido->id)
        ->set('motivo', '')
        ->call('anular')
        ->assertHasErrors('motivo')
        ->set('motivo', 'Lo pidió por error')
        ->call('anular')
        ->assertHasNoErrors();

    expect($pedido->fresh()->estado)->toBe(EstadoPedido::Anulado);
});

test('la ficha no permite operar pedidos de otro grupo', function () {
    $otro = crearFamilia([], [['Ajeno', '5']]);
    $grupoOtro = GrupoFamiliar::find($otro->gruposIds()->first());
    app(PagoService::class)->registrar(Cuota::where('grupo_familiar_id', $grupoOtro->id)->sole(), 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $pedidoAjeno = app(PedidoLibrosService::class)->crear($grupoOtro, [Hijo::where('nombre', 'Ajeno')->value('id') => [($this->libro)('5', Asignatura::Lenguaje)->id]], $this->ejecutivo);

    Livewire::actingAs($this->ejecutivo)->test(PedidosGrupo::class, ['grupoId' => $this->grupo->id])
        ->call('pedirAnulacion', $pedidoAjeno->id)
        ->assertNotFound();
});

test('solo el administrador edita el catálogo; el cambio queda auditado', function () {
    $libro = ($this->libro)('5', Asignatura::Lenguaje);

    Livewire::actingAs($this->ejecutivo)->test(CatalogoLibros::class)->assertForbidden();

    Livewire::actingAs($this->admin)->test(CatalogoLibros::class)
        ->assertSee('5° básico')
        ->set("libros.{$libro->id}.precio", '12.5')
        ->call('guardar', $libro->id)
        ->assertHasErrors()
        ->set("libros.{$libro->id}.precio", '40000')
        ->set("libros.{$libro->id}.activo", false)
        ->call('guardar', $libro->id)
        ->assertHasNoErrors();

    expect($libro->fresh()->precio)->toBe(40000)
        ->and($libro->fresh()->activo)->toBeFalse()
        ->and(Auditoria::where('entidad', 'LibroCatalogo')->where('entidad_id', $libro->id)->where('accion', 'editar')->exists())->toBeTrue();

    // Un libro inactivo no se ofrece.
    $hijo = Hijo::where('nombre', 'Hijo Quinto Uno')->sole();
    $opciones = app(PedidoLibrosService::class)->opciones($this->grupo)->firstWhere('hijo.id', $hijo->id);
    expect($opciones['libros']->pluck('id'))->not->toContain($libro->id);
});

test('cursos 2027: el administrador crea cursos y asigna masivamente por nivel', function () {
    $quinto = Nivel::porCodigo('5');
    $otro = crearFamilia([], [['Hijo Quinto Dos', '5'], ['Hijo Sexto', '6']]);

    Livewire::actingAs($this->ejecutivo)->test(Cursos::class)->assertForbidden();

    $componente = Livewire::actingAs($this->admin)->test(Cursos::class)
        ->set('nivelId', $quinto->id)
        ->set('nuevoCurso', 'Poplar')
        ->call('crearCurso')
        ->assertHasNoErrors()
        ->set('nuevoCurso', 'poplar')
        ->call('crearCurso')
        ->assertHasErrors('nuevoCurso');

    $curso = Curso::where('nombre', 'Poplar')->sole();
    expect($curso->nivel_id)->toBe($quinto->id)
        ->and($curso->anio_escolar_id)->toBe(AnioEscolar::activo()->id);

    // Por defecto se marcan los hijos del nivel sin curso.
    $componente->assertSet('seleccionados', fn ($s) => count($s) === 2)
        ->set('cursoId', $curso->id)
        ->call('asignar')
        ->assertHasNoErrors();

    expect(Hijo::where('curso_id', $curso->id)->pluck('nombre')->sort()->values()->all())->toBe(['Hijo Quinto Dos', 'Hijo Quinto Uno'])
        ->and(Hijo::where('nombre', 'Hijo Sexto')->value('curso_id'))->toBeNull()
        ->and(Auditoria::where('accion', 'asignar_curso')->where('entidad_id', $curso->id)->exists())->toBeTrue();
});

test('no se asigna un curso a hijos de otro nivel', function () {
    $curso = Curso::create(['anio_escolar_id' => AnioEscolar::activo()->id, 'nivel_id' => Nivel::porCodigo('6')->id, 'nombre' => 'Elm']);
    $hijo = Hijo::where('nombre', 'Hijo Quinto Uno')->sole();

    Livewire::actingAs($this->admin)->test(Cursos::class)
        ->set('nivelId', Nivel::porCodigo('6')->id)
        ->set('cursoId', $curso->id)
        ->set('seleccionados', [$hijo->id])
        ->call('asignar');

    expect($hijo->fresh()->curso_id)->toBeNull();
});

test('el consolidado cuenta libros por nivel, curso y asignatura, sin anulados', function () {
    $servicio = app(PedidoLibrosService::class);
    $hijo = Hijo::where('nombre', 'Hijo Quinto Uno')->sole();
    $hija = Hijo::where('nombre', 'Hija Tercero Medio')->sole();
    $curso = Curso::create(['anio_escolar_id' => AnioEscolar::activo()->id, 'nivel_id' => Nivel::porCodigo('5')->id, 'nombre' => 'Poplar']);
    $hijo->update(['curso_id' => $curso->id]);

    $pagado = $servicio->crear($this->grupo, [$hijo->id => [($this->libro)('5', Asignatura::Matematicas)->id, ($this->libro)('5', Asignatura::Lenguaje)->id]], $this->ejecutivo);
    app(PagoService::class)->registrar($pagado, $pagado->total, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $servicio->crear($this->grupo, [$hija->id => [($this->libro)('11', Asignatura::Lenguaje)->id]], $this->ejecutivo);

    $otro = crearFamilia([], [['Otro Quinto', '5']]);
    $grupoOtro = GrupoFamiliar::find($otro->gruposIds()->first());
    app(PagoService::class)->registrar(Cuota::where('grupo_familiar_id', $grupoOtro->id)->sole(), 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $anulado = $servicio->crear($grupoOtro, [Hijo::where('nombre', 'Otro Quinto')->value('id') => [($this->libro)('5', Asignatura::Matematicas)->id]], $this->ejecutivo);
    $servicio->anular($anulado, $this->ejecutivo, 'Error de digitación');

    $filas = collect(app(ConsolidadoLibrosService::class)->filas(AnioEscolar::activo()));

    $mate5 = $filas->first(fn ($f) => $f['nivel'] === '5° básico' && $f['curso'] === 'Poplar' && $f['asignatura'] === 'Matemáticas');
    expect($mate5['pagados'])->toBe(1)->and($mate5['pendientes'])->toBe(0);

    $leng3m = $filas->first(fn ($f) => $f['nivel'] === '3° medio' && $f['asignatura'] === 'Lenguaje');
    expect($leng3m['curso'])->toBe('Curso pendiente')
        ->and($leng3m['pagados'])->toBe(0)
        ->and($leng3m['pendientes'])->toBe(1);

    expect($filas->sum('pagados') + $filas->sum('pendientes'))->toBe(3);
});

test('la exportación del consolidado queda auditada y no incluye nombres', function () {
    Excel::fake();
    $hijo = Hijo::where('nombre', 'Hijo Quinto Uno')->sole();
    app(PedidoLibrosService::class)->crear($this->grupo, [$hijo->id => [($this->libro)('5', Asignatura::Lenguaje)->id]], $this->ejecutivo);

    Livewire::actingAs($this->ejecutivo)->test(ConsolidadoLibros::class)
        ->assertSee('5° básico')
        ->assertDontSee('Hijo Quinto Uno')
        ->call('exportar');

    Excel::assertDownloaded('consolidado-libros-'.AnioEscolar::activo()->anio.'.xlsx', function ($export) {
        $texto = json_encode($export->array(), JSON_UNESCAPED_UNICODE);

        return str_contains($texto, '5° básico') && ! str_contains($texto, 'Hijo Quinto');
    });

    expect(Auditoria::where('accion', 'exportar')->where('entidad', 'consolidado_libros')->where('user_id', $this->ejecutivo->id)->exists())->toBeTrue();
});
