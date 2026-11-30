<?php

use App\Http\Controllers\Admin\InformeImportacionController;
use App\Livewire\Admin\Activaciones;
use App\Livewire\Admin\Auditoria;
use App\Livewire\Admin\Importacion;
use App\Livewire\Admin\Parametros;
use App\Livewire\Admin\SolicitudesCorreccion;
use App\Livewire\Admin\Usuarios;
use App\Livewire\Apoderado\Consentimiento;
use App\Livewire\Apoderado\MiFamilia;
use App\Livewire\Panel\ApoderadosPorValidar;
use App\Livewire\Panel\Buscador;
use App\Livewire\Panel\FichaGrupo;
use App\Livewire\Panel\Inicio as PanelInicio;
use App\Livewire\Panel\Papelera;
use App\Livewire\Panel\RegistrarFamilia;
use App\Livewire\Publico\ActivarCuenta;
use App\Livewire\Publico\Registro;
use App\Livewire\Publico\SolicitarCorreccion;
use App\Livewire\Seguridad\DosFactores;
use Illuminate\Support\Facades\Route;

// --- Público ---
Route::view('/', 'welcome')->name('home');
Route::view('/privacidad', 'legal.privacidad-v1')->name('privacidad');
Route::get('/solicitar-correccion', SolicitarCorreccion::class)->name('solicitar-correccion');

Route::middleware('guest')->group(function () {
    Route::get('/registro', Registro::class)->name('registro');
    Route::get('/activar/{token}', ActivarCuenta::class)
        ->where('token', '[A-Za-z0-9]{64}')
        ->name('activar');
});

// --- Autenticado ---
Route::middleware('auth')->group(function () {
    Route::redirect('/dashboard', '/inicio')->name('dashboard');

    Route::view('/perfil', 'profile')->name('profile');

    Route::get('/seguridad/dos-factores', DosFactores::class)
        ->middleware('password.confirm')
        ->name('seguridad.dos-factores');

    Route::get('/consentimiento', Consentimiento::class)->middleware('verified')->name('consentimiento');

    // Punto de entrada tras el login: el personal va al panel; el apoderado a su familia.
    Route::get('/inicio', function () {
        return request()->user()->esPersonal()
            ? redirect()->route('panel')
            : redirect()->route('mi-familia');
    })->name('inicio');

    // --- Apoderado (correo verificado y política vigente aceptada) ---
    Route::middleware(['verified', 'consentimiento'])->group(function () {
        Route::get('/mi-familia', MiFamilia::class)->name('mi-familia');
    });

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
            Route::get('/activaciones', Activaciones::class)->name('activaciones');
        });
    });
});

require __DIR__.'/auth.php';
