<?php

use App\Enums\MedioPago;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\ApoderadoHijo;
use App\Models\Auditoria;
use App\Models\Consentimiento;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\Pago;
use App\Models\User;
use App\Services\ConsentimientoService;
use App\Services\PagoService;
use App\Services\Parametros;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    sembrarBase();
    Mail::fake();
    $this->ejecutivo = User::factory()->ejecutivo()->create();

    // Grupo sin actividad hace 6 años (retención por defecto: 5).
    $this->travelTo(now()->subYears(6));
    $this->antiguo = crearFamilia(['nombre' => 'Apoderado Antiguo', 'email' => 'antiguo@example.com', 'ejecutivo' => $this->ejecutivo], [['Hijo Antiguo', '5']]);
    $this->grupoAntiguo = GrupoFamiliar::find($this->antiguo->gruposIds()->first());
    app(PagoService::class)->registrar(Cuota::where('grupo_familiar_id', $this->grupoAntiguo->id)->sole(), 12000, MedioPago::Efectivo, now(), null, $this->ejecutivo);
    app(ConsentimientoService::class)->registrar($this->antiguo);
    $this->travelBack();

    $this->vigente = crearFamilia(['nombre' => 'Apoderado Vigente', 'email' => 'vigente@example.com', 'ejecutivo' => $this->ejecutivo], [['Hijo Vigente', '3']]);
});

test('§12: cpp:retencion anonimiza los grupos sin actividad por más de retencion_anios y conserva los montos', function () {
    $this->artisan('cpp:retencion')->assertSuccessful();

    $apoderado = Apoderado::withTrashed()->find($this->antiguo->id);
    expect($apoderado->nombre)->toBe('Anonimizado')
        ->and($apoderado->email)->toBeNull()
        ->and($apoderado->telefono_cifrado)->toBeNull()
        ->and($apoderado->documento_cifrado)->toBeNull()
        ->and($apoderado->documento_hash)->toBeNull()
        ->and(Hijo::where('grupo_familiar_id', $this->grupoAntiguo->id)->value('nombre'))->toBe('Anonimizado')
        ->and($this->grupoAntiguo->fresh()->anonimizado_at)->not->toBeNull()
        ->and(Consentimiento::where('apoderado_id', $apoderado->id)->whereNotNull('ip')->exists())->toBeFalse();

    // Montos intactos para la contabilidad.
    expect(Pago::sole()->monto)->toBe(12000)
        ->and(Cuota::where('grupo_familiar_id', $this->grupoAntiguo->id)->value('monto'))->toBe(12000);

    // El grupo con actividad reciente no se toca.
    expect(Apoderado::find($this->vigente->id)->nombre)->toBe('Apoderado Vigente');

    // Auditoría sin datos personales.
    $registro = Auditoria::where('accion', 'anonimizar')->where('entidad_id', $this->grupoAntiguo->id)->sole();
    expect(json_encode($registro->cambios))->not->toContain('Antiguo')->not->toContain('antiguo@');
});

test('--dry-run informa totales y no cambia nada', function () {
    $this->artisan('cpp:retencion --dry-run')
        ->expectsOutputToContain('Grupos a anonimizar: 1')
        ->doesntExpectOutputToContain('Apoderado Antiguo')
        ->assertSuccessful();

    expect(Apoderado::find($this->antiguo->id)->nombre)->toBe('Apoderado Antiguo')
        ->and($this->grupoAntiguo->fresh()->anonimizado_at)->toBeNull();
});

test('respeta el parámetro retencion_anios', function () {
    app(Parametros::class)->set('retencion_anios', 7);

    $this->artisan('cpp:retencion')->assertSuccessful();

    expect(Apoderado::find($this->antiguo->id)->nombre)->toBe('Apoderado Antiguo');
});

test('un pago reciente cuenta como actividad', function () {
    $cuota = Cuota::where('grupo_familiar_id', $this->grupoAntiguo->id)->sole();
    Pago::query()->update(['fecha_pago' => now()->subMonth()]);

    $this->artisan('cpp:retencion')->assertSuccessful();

    expect(Apoderado::find($this->antiguo->id)->nombre)->toBe('Apoderado Antiguo')
        ->and($cuota->fresh()->monto)->toBe(12000);
});

test('un apoderado que también está en un grupo activo no se anonimiza', function () {
    $hijoVigente = Hijo::where('nombre', 'Hijo Vigente')->sole();
    ApoderadoHijo::create([
        'apoderado_id' => $this->antiguo->id,
        'hijo_id' => $hijoVigente->id,
        'anio_escolar_id' => AnioEscolar::activo()->id,
        'vigente_desde' => now()->toDateString(),
    ]);

    $this->artisan('cpp:retencion')->assertSuccessful();

    expect(Apoderado::find($this->antiguo->id)->nombre)->toBe('Apoderado Antiguo')
        ->and(Hijo::where('grupo_familiar_id', $this->grupoAntiguo->id)->value('nombre'))->toBe('Anonimizado');
});

test('es idempotente', function () {
    $this->artisan('cpp:retencion')->assertSuccessful();
    $this->artisan('cpp:retencion --dry-run')->expectsOutputToContain('Grupos a anonimizar: 0')->assertSuccessful();
});

test('está programado una vez al año', function () {
    $eventos = collect(app(Schedule::class)->events())
        ->filter(fn ($e) => str_contains($e->command ?? '', 'cpp:retencion'));

    expect($eventos)->toHaveCount(1)
        ->and($eventos->first()->expression)->toBe('0 3 1 3 *');
});
