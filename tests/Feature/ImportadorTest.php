<?php

use App\Enums\EstadoApoderado;
use App\Enums\EstadoCuota;
use App\Livewire\Admin\Importacion;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\ApoderadoHijo;
use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\GrupoFamiliar;
use App\Models\Hijo;
use App\Models\User;
use App\Services\Importacion\ImportacionException;
use App\Services\ImportadorMatricula;
use App\Services\Rut;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Fixtures\MatriculaSintetica;

beforeEach(function () {
    sembrarBase();
    $this->archivos = MatriculaSintetica::generar();
    $this->origen = AnioEscolar::where('anio', 2026)->first();
    $this->destino = AnioEscolar::where('anio', 2027)->first();
});

function importarSintetico(bool $simular = false)
{
    return app(ImportadorMatricula::class)->importar(
        array_values(test()->archivos),
        test()->origen,
        test()->destino,
        $simular,
    );
}

/** Todo el contenido persistido (texto plano, con campos cifrados descifrados). */
function volcadoBaseDeDatos(): string
{
    $apoderados = Apoderado::withTrashed()->get()->map(fn (Apoderado $a) => $a->getAttributes() + [
        'telefono_descifrado' => $a->telefono_cifrado,
        'documento_descifrado' => $a->documento_cifrado,
    ]);

    return json_encode([
        DB::table('grupos_familiares')->get(),
        DB::table('hijos')->get(),
        DB::table('apoderado_hijo')->get(),
        DB::table('cuotas')->get(),
        DB::table('auditoria')->get(),
        DB::table('cursos')->get(),
        $apoderados,
    ], JSON_UNESCAPED_UNICODE);
}

test('el informe coincide con los totales esperados del Excel sintético', function () {
    $informe = importarSintetico()->toArray();

    expect($informe['totales'])->toBe(MatriculaSintetica::ESPERADO);

    ksort($informe['hijos_por_nivel'], SORT_NATURAL);
    $esperado = MatriculaSintetica::ESPERADO_POR_NIVEL;
    ksort($esperado, SORT_NATURAL);
    expect($informe['hijos_por_nivel'])->toBe($esperado);
});

test('crea grupos, apoderados importados, hijos, vínculos y una cuota por grupo', function () {
    importarSintetico();

    expect(GrupoFamiliar::count())->toBe(8)
        ->and(Apoderado::count())->toBe(9)
        ->and(Hijo::count())->toBe(11)
        ->and(ApoderadoHijo::count())->toBe(11)
        ->and(Cuota::count())->toBe(8);

    expect(Apoderado::where('estado', '!=', EstadoApoderado::Importado->value)->count())->toBe(0)
        ->and(Apoderado::whereNotNull('documento_cifrado')->count())->toBe(0)
        ->and(Apoderado::whereNotNull('documento_hash')->count())->toBe(0);

    $cuota = Cuota::first();
    expect($cuota->monto)->toBe(12000)
        ->and($cuota->estado)->toBe(EstadoCuota::Pendiente)
        ->and($cuota->anio_escolar_id)->toBe($this->destino->id);

    expect(GrupoFamiliar::pluck('codigo')->every(fn ($c) => preg_match('/^GF-\d{5}$/', $c)))->toBeTrue();
    expect(Hijo::whereNotNull('curso_id')->count())->toBe(0);
});

test('dos hermanos no generan dos cuotas', function () {
    importarSintetico();

    $hermanos = Hijo::whereIn('nombre', ['Ana Prueba Uno', 'Benja Prueba Uno'])->get();

    expect($hermanos)->toHaveCount(2)
        ->and($hermanos->pluck('grupo_familiar_id')->unique())->toHaveCount(1)
        ->and(Cuota::where('grupo_familiar_id', $hermanos->first()->grupo_familiar_id)->count())->toBe(1);
});

test('proyecta niveles a 2027: Green→K, Kinder→1°, 9°→10 y deja pendiente el curso raro', function () {
    importarSintetico();

    $nivel = fn (string $nombre) => Hijo::where('nombre', $nombre)->first()?->nivel?->codigo;

    expect($nivel('Ana Prueba Uno'))->toBe('K')
        ->and($nivel('Benja Prueba Uno'))->toBe('1')
        ->and($nivel('Julio Duplicado'))->toBe('4')
        ->and($nivel('Luis Prueba Seis'))->toBe('10')
        ->and($nivel('Nico Prueba Siete'))->toBe('12')
        ->and($nivel('Pía Curso Raro'))->toBeNull()
        ->and(Hijo::where('nombre', 'Pía Curso Raro')->exists())->toBeTrue();
});

test('descarta retirados, egresados y filas sin nombre; resuelve el duplicado por cambio de curso', function () {
    importarSintetico();

    expect(Hijo::whereIn('nombre', ['Hugo Retirado', 'Irene Retirada', 'Mía Egresada', 'Olivia Sola Egresada'])->count())->toBe(0)
        ->and(Hijo::where('nombre', 'Julio Duplicado')->count())->toBe(1)
        ->and(Apoderado::where('nombre', 'Sergio Ocho')->exists())->toBeFalse()
        ->and(Apoderado::where('nombre', 'Alguien Sin Hijo')->exists())->toBeFalse();
});

test('agrupa por correo sin importar mayúsculas ni espacios, y sin correo por nombre del apoderado', function () {
    importarSintetico();

    $uno = Apoderado::where('nombre', 'Carla Madre Uno')->sole();
    expect($uno->email)->toBe('familia.uno@example.com');

    $pedro = Apoderado::where('nombre', 'Pedro Padre Dos')->sole();
    expect($pedro->email)->toBeNull()
        ->and(Hijo::whereIn('nombre', ['Dante Prueba Dos', 'Elisa Prueba Dos'])->pluck('grupo_familiar_id')->unique())->toHaveCount(1);
});

test('un correo con dos apoderados distintos crea ambos en el mismo grupo marcado para revisión', function () {
    importarSintetico();

    $apoderados = Apoderado::where('email', 'compartido@example.com')->get();
    expect($apoderados)->toHaveCount(2);

    $grupos = Hijo::whereIn('nombre', ['Fabián Prueba Tres', 'Gabriela Prueba Tres'])->pluck('grupo_familiar_id')->unique();
    expect($grupos)->toHaveCount(1);

    $grupo = GrupoFamiliar::find($grupos->first());
    expect($grupo->revision_pendiente)->toBeTrue()
        ->and(GrupoFamiliar::where('revision_pendiente', true)->count())->toBe(1);
});

test('normaliza y cifra teléfonos; los raros quedan vacíos', function () {
    importarSintetico();

    $telefono = fn (string $nombre) => Apoderado::where('nombre', $nombre)->sole()->telefono_cifrado;

    expect($telefono('Carla Madre Uno'))->toBe('+56912345678')
        ->and($telefono('Laura Tres'))->toBe('+56987654321')
        ->and($telefono('Marcos Tres'))->toBe('+56911112222')
        ->and($telefono('Tomás Nueve'))->toBe('+56987654321')
        ->and($telefono('Olga Cinco'))->toBeNull()
        ->and($telefono('Rosa Siete'))->toBeNull()
        ->and($telefono('Pedro Padre Dos'))->toBeNull();

    $crudo = DB::table('apoderados')->where('nombre', 'Carla Madre Uno')->value('telefono_cifrado');
    expect($crudo)->not->toContain('912345678');
});

test('la columna Observación, RUT, fechas de nacimiento y domicilios no se persisten', function () {
    importarSintetico();

    $volcado = volcadoBaseDeDatos();

    expect($volcado)
        ->not->toContain('Rodolfo')
        ->not->toContain('RIT C-0000')
        ->not->toContain('977777777')
        ->not->toContain('OBS-SECRETA')
        ->not->toContain(MatriculaSintetica::DOMICILIO_SECRETO)
        ->not->toContain('Pasaje Ficticio')
        ->not->toContain(MatriculaSintetica::FECHA_NACIMIENTO_SECRETA)
        ->not->toContain('933330000');

    foreach (range(21000001, 21000017) as $cuerpo) {
        $rut = Rut::normalizar($cuerpo.'-'.Rut::digitoVerificador((string) $cuerpo));
        expect($volcado)->not->toContain($rut)
            ->not->toContain((string) $cuerpo);
    }
});

test('el dry-run no deja ningún cambio pero informa los mismos totales', function () {
    $informe = importarSintetico(simular: true)->toArray();

    expect($informe['simulacion'])->toBeTrue()
        ->and($informe['totales'])->toBe(MatriculaSintetica::ESPERADO)
        ->and(GrupoFamiliar::withTrashed()->count())->toBe(0)
        ->and(Apoderado::withTrashed()->count())->toBe(0)
        ->and(Hijo::withTrashed()->count())->toBe(0)
        ->and(Cuota::count())->toBe(0);

    $auditoria = Auditoria::where('accion', 'importar')->sole();
    expect($auditoria->cambios['simulacion'])->toBeTrue();
});

test('registra una sola auditoría "importar" con totales y sin datos personales', function () {
    $ultimoId = Auditoria::max('id') ?? 0;

    importarSintetico();

    // Ninguna fila por cada grupo/apoderado/hijo: solo el resumen.
    $registros = Auditoria::where('id', '>', $ultimoId)->get();
    expect($registros)->toHaveCount(1)
        ->and($registros->first()->accion)->toBe('importar')
        ->and($registros->first()->cambios['totales']['hijos_importados'])->toBe(11);

    expect(json_encode($registros->first()->cambios))->not->toContain('@example.com')->not->toContain('Prueba');
});

test('no permite importar dos veces al mismo año', function () {
    importarSintetico();

    importarSintetico();
})->throws(ImportacionException::class, 'ya se realizó');

test('rechaza un archivo con otro formato', function () {
    $ruta = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
    $libro = new Spreadsheet;
    $libro->getActiveSheet()->fromArray(['a', 'b', 'c'], null, 'A1');
    (new Xlsx($libro))->save($ruta);

    try {
        app(ImportadorMatricula::class)->importar([$ruta], $this->origen, $this->destino, true);
    } finally {
        @unlink($ruta);
    }
})->throws(ImportacionException::class, 'formato esperado');

test('el comando cpp:importar --dry-run muestra solo totales', function () {
    $this->artisan('cpp:importar', [
        'archivos' => array_values($this->archivos),
        '--dry-run' => true,
    ])
        ->expectsOutputToContain('SIMULACIÓN')
        ->doesntExpectOutputToContain('Prueba')
        ->doesntExpectOutputToContain('@example.com')
        ->assertSuccessful();

    expect(GrupoFamiliar::count())->toBe(0);
});

test('el comando importa de verdad sin --dry-run', function () {
    $this->artisan('cpp:importar', ['archivos' => array_values($this->archivos)])->assertSuccessful();

    expect(GrupoFamiliar::count())->toBe(8);
});

test('la pantalla de importación simula, deja el informe descargable y borra los archivos subidos', function () {
    // Disco falso: no toca storage/app/private/import, donde pueden estar los Excel reales.
    Storage::fake('local');
    $admin = User::factory()->administrador()->conDosFactores()->create();
    $this->actingAs($admin);

    $subidas = collect($this->archivos)->map(
        fn ($ruta) => UploadedFile::fake()->createWithContent(basename($ruta), file_get_contents($ruta))
    )->values()->all();

    Livewire::test(Importacion::class)
        ->set('archivos', $subidas)
        ->set('simular', true)
        ->call('importar')
        ->assertHasNoErrors()
        ->assertSet('informe.totales.grupos_creados', 8)
        ->assertSet('archivos', []);

    expect(GrupoFamiliar::count())->toBe(0);

    $restantes = collect(Storage::disk('local')->allFiles('import'))->filter(fn ($f) => str_ends_with($f, '.xlsx'));
    expect($restantes)->toBeEmpty();

    $respuesta = $this->get(route('admin.importacion.informe'))->assertOk();
    expect($respuesta->headers->get('content-type'))->toContain('text/csv')
        ->and($respuesta->getContent())->toContain('"Grupos familiares creados";8')
        ->and($respuesta->getContent())->not->toContain('@example.com');

    expect(Auditoria::where('accion', 'exportar')->where('entidad', 'InformeImportacion')->exists())->toBeTrue();
});

test('solo el administrador puede importar o descargar el informe', function () {
    $ejecutivo = User::factory()->ejecutivo()->conDosFactores()->create();

    $this->actingAs($ejecutivo)->get(route('admin.importacion'))->assertForbidden();
    $this->actingAs($ejecutivo)->get(route('admin.importacion.informe'))->assertForbidden();
    Livewire::actingAs($ejecutivo)->test(Importacion::class)->assertForbidden();
});

test('la ruta de importación y los xlsx están en .gitignore', function () {
    $gitignore = file_get_contents(base_path('.gitignore'));

    expect($gitignore)->toContain('*.xlsx')->toContain('/storage/app/private/import/');
});
