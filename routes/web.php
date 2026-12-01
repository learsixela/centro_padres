<?php

use App\Http\Controllers\Admin\InformeImportacionController;
use App\Http\Controllers\Panel\ReciboController;
use App\Livewire\Admin\Auditoria;
use App\Livewire\Admin\CatalogoLibros;
use App\Livewire\Admin\Cursos;
use App\Livewire\Admin\Importacion;
use App\Livewire\Admin\Parametros;
use App\Livewire\Admin\SolicitudesCorreccion;
use App\Livewire\Admin\SolicitudesDerechos;
use App\Livewire\Admin\Usuarios;
use App\Livewire\Panel\ApoderadosPorValidar;
use App\Livewire\Panel\Buscador;
use App\Livewire\Panel\ConsolidadoLibros;
use App\Livewire\Panel\Cuadre;
use App\Livewire\Panel\FichaGrupo;
use App\Livewire\Panel\Inicio as PanelInicio;
use App\Livewire\Panel\Papelera;
use App\Livewire\Panel\RegistrarFamilia;
use App\Livewire\Panel\Reportes;
use App\Livewire\Panel\Transferencias;
use App\Livewire\Publico\ConsultarCuota;
use App\Livewire\Publico\InformarTransferencia;
use App\Livewire\Publico\MisDatos;
use App\Livewire\Publico\PedidoLibros as PedidoLibrosPublico;
use App\Livewire\Publico\Registro;
use App\Livewire\Publico\SolicitarCorreccion;
use App\Livewire\Publico\SolicitarLibros;
use App\Livewire\Seguridad\DosFactores;
use Illuminate\Support\Facades\Route;

// --- Público ---
Route::view('/', 'welcome')->name('home');
Route::view('/privacidad', 'legal.privacidad-v1')->name('privacidad');
// Los apoderados no tienen cuenta: todo lo suyo son formularios públicos.
Route::get('/registro', Registro::class)->name('registro');
Route::get('/solicitar-correccion', SolicitarCorreccion::class)->name('solicitar-correccion');
Route::get('/informar-transferencia', InformarTransferencia::class)->name('informar-transferencia');
Route::get('/consultar-cuota', ConsultarCuota::class)->name('consultar-cuota');
Route::get('/mis-datos', MisDatos::class)->name('mis-datos');
Route::get('/libros', SolicitarLibros::class)->name('libros');
// Enlace firmado y temporal que llega solo al correo registrado.
Route::get('/libros/pedido/{grupo}', PedidoLibrosPublico::class)
    ->whereNumber('grupo')
    ->middleware(['signed', 'cache.headers:no_store;private', 'throttle:30,1'])
    ->name('libros.pedido');

// --- Personal autenticado (ejecutivos y administradores) ---
Route::middleware('auth')->group(function () {
    Route::redirect('/dashboard', '/inicio')->name('dashboard');

    Route::view('/perfil', 'profile')->name('profile');

    Route::get('/seguridad/dos-factores', DosFactores::class)
        ->middleware('password.confirm')
        ->name('seguridad.dos-factores');

    // Punto de entrada tras el login.
    Route::redirect('/inicio', '/panel')->name('inicio');

    // --- Panel (ejecutivo y administrador, con 2FA obligatorio) ---
    Route::prefix('panel')->middleware(['can:acceder-panel', 'dos-factores'])->group(function () {
        Route::get('/', PanelInicio::class)->name('panel');

        Route::name('panel.')->group(function () {
            Route::get('/buscar', Buscador::class)->name('buscar');
            Route::get('/grupos/{grupo}', FichaGrupo::class)->whereNumber('grupo')->name('grupo');
            Route::get('/registrar-familia', RegistrarFamilia::class)->name('registrar-familia');
            Route::get('/apoderados-por-validar', ApoderadosPorValidar::class)->name('por-validar');
            Route::get('/papelera', Papelera::class)->name('papelera');
            Route::get('/transferencias', Transferencias::class)->name('transferencias');
            Route::get('/cuadre', Cuadre::class)->name('cuadre');
            Route::get('/pagos/{pago}/recibo.pdf', ReciboController::class)->whereNumber('pago')->name('recibo');
            Route::get('/libros/consolidado', ConsolidadoLibros::class)->name('consolidado-libros');
            Route::get('/reportes', Reportes::class)->name('reportes');
        });

        Route::prefix('admin')->name('admin.')->middleware('can:administrar')->group(function () {
            Route::get('/parametros', Parametros::class)->name('parametros');
            Route::get('/usuarios', Usuarios::class)->name('usuarios');
            Route::get('/auditoria', Auditoria::class)->name('auditoria');
            Route::get('/importacion', Importacion::class)->name('importacion');
            Route::get('/importacion/informe.csv', InformeImportacionController::class)->name('importacion.informe');
            Route::get('/solicitudes', SolicitudesCorreccion::class)->name('solicitudes');
            Route::get('/catalogo-libros', CatalogoLibros::class)->name('catalogo-libros');
            Route::get('/cursos', Cursos::class)->name('cursos');
            Route::get('/derechos', SolicitudesDerechos::class)->name('derechos');
        });
    });
});

require __DIR__.'/auth.php';
