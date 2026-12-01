<?php

use Illuminate\Support\Facades\Route;

/*
| TRUSTED_PROXIES debe aplicarse en las peticiones web: detrás de Cloudflare
| Tunnel o Tailscale Serve, la app debe ver la IP real del cliente (para los
| límites de intentos por IP) y que la conexión es HTTPS (enlaces y cookies).
*/

beforeEach(function () {
    Route::get('/_prueba-proxy', fn () => response()->json([
        'ip' => request()->ip(),
        'https' => request()->isSecure(),
    ]));
});

function viaProxy()
{
    return test()->withServerVariables([
        'REMOTE_ADDR' => '172.18.0.5',            // contenedor cloudflared / puerta de enlace de Docker
        'HTTP_X_FORWARDED_FOR' => '200.1.2.3',    // IP real del apoderado
        'HTTP_X_FORWARDED_PROTO' => 'https',
    ])->getJson('/_prueba-proxy');
}

test('con TRUSTED_PROXIES se usan la IP real del cliente y el esquema HTTPS', function () {
    config(['trustedproxy.proxies' => '172.16.0.0/12']);

    viaProxy()->assertJson(['ip' => '200.1.2.3', 'https' => true]);
});

test('sin TRUSTED_PROXIES no se confía en las cabeceras (no se puede falsear la IP)', function () {
    config(['trustedproxy.proxies' => null]);

    viaProxy()->assertJson(['ip' => '172.18.0.5', 'https' => false]);
});

test('el valor se lee de la configuración (cargada después del .env)', function () {
    expect(config()->has('trustedproxy.proxies'))->toBeTrue();
});
