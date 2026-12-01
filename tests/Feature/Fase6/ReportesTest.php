<?php

use App\Enums\MedioPago;
use App\Livewire\Panel\Reportes;
use App\Models\AnioEscolar;
use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Pago;
use App\Models\User;
use App\Services\DevolucionService;
use App\Services\PagoService;
use App\Services\ReportesService;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    $this->ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();
    $this->admin = User::factory()->administrador()->conDosFactores()->create();
    $pagos = app(PagoService::class);

    $cuotaDe = fn ($apoderado) => Cuota::where('grupo_familiar_id', $apoderado->gruposIds()->first())->sole();

    // Familia al día con dos hijos en 5° básico.
    $this->alDia = crearFamilia(['nombre' => 'Familia Al Dia', 'email' => 'aldia@example.com'], [['Uno Al Dia', '5'], ['Dos Al Dia', '5']]);
    $this->pagoAlDia = $pagos->registrar($cuotaDe($this->alDia), 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);

    // Familia con abono parcial (5° básico) y otra sin pagar (1° medio).
    $this->parcial = crearFamilia(['nombre' => 'Familia Parcial', 'email' => 'parcial@example.com'], [['Hijo Parcial', '5']]);
    $pagos->registrar($cuotaDe($this->parcial), 5000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    $this->morosa = crearFamilia(['nombre' => 'Familia Morosa', 'email' => 'morosa@example.com', 'telefono' => '+56977778888'], [['Hijo Moroso', '9']]);
});

test('recaudación por nivel/curso cuenta alumnos según el estado de la cuota de su grupo', function () {
    $filas = collect(app(ReportesService::class)->recaudacion(AnioEscolar::activo()));

    $quinto = $filas->firstWhere('nivel', '5° básico');
    expect($quinto['curso'])->toBe('Curso pendiente')
        ->and($quinto['alumnos'])->toBe(3)
        ->and($quinto['al_dia'])->toBe(2)
        ->and($quinto['parcial'])->toBe(1)
        ->and($quinto['pendiente'])->toBe(0);

    $medio = $filas->firstWhere('nivel', '1° medio');
    expect($medio['pendiente'])->toBe(1);

    $totales = app(ReportesService::class)->totalesRecaudacion(AnioEscolar::activo());
    expect($totales['cuotas'])->toBe(17000)
        ->and($totales['grupos'])->toBe(3)
        ->and($totales['grupos_al_dia'])->toBe(1);
});

test('morosos lista solo cuotas pendientes o parciales, sin RUT ni teléfono', function () {
    $filas = collect(app(ReportesService::class)->morosos(AnioEscolar::activo()));

    expect($filas)->toHaveCount(2)
        ->and($filas->pluck('saldo')->sort()->values()->all())->toBe([7000, 12000])
        ->and(json_encode($filas, JSON_UNESCAPED_UNICODE))->toContain('Familia Morosa')
        ->not->toContain('Familia Al Dia')
        ->not->toContain('977778888');
});

test('ver el listado de morosos queda auditado', function () {
    Livewire::actingAs($this->ejecutivo)->test(Reportes::class)
        ->set('tipo', 'morosos')
        ->assertSee('Familia Morosa');

    expect(Auditoria::where('accion', 'ver_listado')->where('entidad', 'morosos')->where('user_id', $this->ejecutivo->id)->exists())->toBeTrue();
});

test('cada exportación queda auditada; la de morosos es solo del administrador', function () {
    Excel::fake();

    Livewire::actingAs($this->ejecutivo)->test(Reportes::class)
        ->set('tipo', 'recaudacion')->call('exportar')
        ->set('tipo', 'morosos')->call('exportar')->assertForbidden();

    Excel::assertDownloaded('recaudacion-'.AnioEscolar::activo()->anio.'.xlsx');
    expect(Auditoria::where('accion', 'exportar')->where('entidad', 'reporte_recaudacion')->exists())->toBeTrue()
        ->and(Auditoria::where('accion', 'exportar')->where('entidad', 'reporte_morosos')->exists())->toBeFalse();

    Livewire::actingAs($this->admin)->test(Reportes::class)->set('tipo', 'morosos')->call('exportar');
    Excel::assertDownloaded('morosos-'.AnioEscolar::activo()->anio.'.xlsx', fn ($export) => count($export->array()) === 2);
    expect(Auditoria::where('accion', 'exportar')->where('entidad', 'reporte_morosos')->where('user_id', $this->admin->id)->exists())->toBeTrue();
});

test('el reporte de devoluciones filtra por rango de fechas', function () {
    app(DevolucionService::class)->registrar(Cuota::find($this->pagoAlDia->cuota_id), $this->pagoAlDia, 2000, MedioPago::Efectivo, now(), 'Retiro del alumno', $this->ejecutivo);

    $hoy = app(ReportesService::class)->devoluciones(now()->startOfDay(), now());
    $ayer = app(ReportesService::class)->devoluciones(now()->subDays(2), now()->subDay());

    expect($hoy)->toHaveCount(1)
        ->and($hoy[0]['monto'])->toBe(2000)
        ->and($hoy[0]['grupo'])->toBe(GrupoFamiliar::find($this->alDia->gruposIds()->first())->codigo)
        ->and($ayer)->toHaveCount(0);
});

test('los reportes son solo para el personal', function () {
    auth()->logout();
    $this->get(route('panel.reportes'))->assertRedirect(route('login'));

    expect(Pago::count())->toBe(2);
});
