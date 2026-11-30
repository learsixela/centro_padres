<?php

use App\Http\Controllers\Admin\InformeImportacionController;
use App\Livewire\Admin\Auditoria;
use App\Livewire\Admin\Importacion;
use App\Livewire\Admin\Parametros;
use App\Livewire\Admin\SolicitudesCorreccion;
use App\Livewire\Admin\Usuarios;
use App\Livewire\Panel\ApoderadosPorValidar;
use App\Livewire\Panel\Buscador;
use App\Livewire\Panel\FichaGrupo;
use App\Livewire\Panel\Inicio as PanelInicio;
use App\Livewire\Panel\Papelera;
use App\Livewire\Panel\RegistrarFamilia;
use App\Livewire\Publico\Registro;
use App\Livewire\Publico\SolicitarCorreccion;
use App\Livewire\Seguridad\DosFactores;
use Illuminate\Support\Facades\Route;

// --- Público ---
Route::view('/', 'welcome')->name('home');
Route::view('/privacidad', 'legal.privacidad-v1')->name('privacidad');
// Los apoderados no tienen cuenta: todo lo suyo son formularios públicos.
Route::get('/registro', Registro::class)->name('registro');
Route::get('/solicitar-correccion', SolicitarCorreccion::class)->name('solicitar-correccion');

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
        });

        Route::prefix('admin')->name('admin.')->middleware('can:administrar')->group(function () {
            Route::get('/parametros', Parametros::class)->name('parametros');
            Route::get('/usuarios', Usuarios::class)->name('usuarios');
            Route::get('/auditoria', Auditoria::class)->name('auditoria');
            Route::get('/importacion', Importacion::class)->name('importacion');
            Route::get('/importacion/informe.csv', InformeImportacionController::class)->name('importacion.informe');
            Route::get('/solicitudes', SolicitudesCorreccion::class)->name('solicitudes');
        });
    });
});

require __DIR__.'/auth.php';
