<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\EntradaPublica;
use App\Http\Middleware\ExigirDosFactores;
use App\Http\Middleware\UsuarioActivo;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global (antes que todo): la entrada pública solo ve los formularios de apoderados.
        $middleware->prepend(EntradaPublica::class);

        $middleware->web(append: [
            CabecerasSeguridad::class,
            UsuarioActivo::class,
        ]);

        $middleware->alias([
            'dos-factores' => ExigirDosFactores::class,
        ]);

        // Proxies de confianza: se leen de config/trustedproxy.php (TRUSTED_PROXIES).
        // No usar env() aquí: en las peticiones web se evalúa antes de cargar el .env.
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Nunca reenviar al formulario ni registrar datos sensibles.
        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'documento',
            'telefono',
            'code',
            'recovery_code',
        ]);

        // §12 Logs: el mensaje de QueryException incluye los valores (correos,
        // hashes, nombres). Se registra solo el código y el SQL con "?".
        $exceptions->report(function (QueryException $e) {
            Log::error('Error de base de datos', [
                'codigo' => $e->errorInfo[0] ?? $e->getCode(),
                'sql' => $e->getSql(),
            ]);

            return false;
        });
    })->create();
