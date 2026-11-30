<?php

use App\Http\Middleware\CabecerasSeguridad;
use App\Http\Middleware\ExigirConsentimientoVigente;
use App\Http\Middleware\ExigirDosFactores;
use App\Http\Middleware\UsuarioActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            CabecerasSeguridad::class,
            UsuarioActivo::class,
        ]);

        $middleware->alias([
            'dos-factores' => ExigirDosFactores::class,
            'consentimiento' => ExigirConsentimientoVigente::class,
        ]);

        // Solo si hay Cloudflare Tunnel o reverse proxy delante (TRUSTED_PROXIES).
        $middleware->trustProxies(at: env('TRUSTED_PROXIES'));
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
    })->create();
