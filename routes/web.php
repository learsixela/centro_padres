<?php

use App\Http\Controllers\Admin\InformeImportacionController;
use App\Livewire\Admin\Auditoria;
use App\Livewire\Admin\Importacion;
use App\Livewire\Admin\Parametros;
use App\Livewire\Admin\Usuarios;
use App\Livewire\Panel\Inicio as PanelInicio;
use App\Livewire\Seguridad\DosFactores;
use Illuminate\Support\Facades\Route;

// --- Público ---
Route::view('/', 'welcome')->name('home');
Route::view('/privacidad', 'legal.privacidad-v1')->name('privacidad');

// --- Autenticado ---
Route::middleware('auth')->group(function () {
    // Punto de entrada tras el login: el personal va al panel.
    Route::get('/inicio', function () {
        return request()->user()->esPersonal()
            ? redirect()->route('panel')
            : view('apoderado.inicio');
    })->name('inicio');

    Route::redirect('/dashboard', '/inicio')->name('dashboard');

    Route::view('/perfil', 'profile')->name('profile');

    Route::get('/seguridad/dos-factores', DosFactores::class)
        ->middleware('password.confirm')
        ->name('seguridad.dos-factores');

    // --- Panel (ejecutivo y administrador, con 2FA obligatorio) ---
    Route::prefix('panel')->middleware(['can:acceder-panel', 'dos-factores'])->group(function () {
        Route::get('/', PanelInicio::class)->name('panel');

        Route::prefix('admin')->name('admin.')->middleware('can:administrar')->group(function () {
            Route::get('/parametros', Parametros::class)->name('parametros');
            Route::get('/usuarios', Usuarios::class)->name('usuarios');
            Route::get('/auditoria', Auditoria::class)->name('auditoria');
            Route::get('/importacion', Importacion::class)->name('importacion');
            Route::get('/importacion/informe.csv', InformeImportacionController::class)->name('importacion.informe');
        });
    });
});

require __DIR__.'/auth.php';
