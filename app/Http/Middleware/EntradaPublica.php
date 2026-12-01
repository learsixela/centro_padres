<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrada pública (Cloudflare Tunnel): solo los formularios de apoderados.
 * El login, el panel y la administración existen únicamente por la entrada
 * interna (Tailscale), así que desde internet no hay dónde probar
 * contraseñas ni ver datos del panel.
 *
 * nginx marca la entrada con la variable de servidor CPP_ENTRADA (fastcgi
 * param, no cabecera HTTP: el cliente no la puede falsear). Sin marca
 * (desarrollo, tests) todo funciona como siempre.
 */
class EntradaPublica
{
    /** Rutas permitidas por la entrada pública (patrones de Request::is). */
    public const PERMITIDAS = [
        '/',
        'privacidad',
        'registro',
        'solicitar-correccion',
        'informar-transferencia',
        'consultar-cuota',
        'libros',
        'libros/pedido/*',
        'mis-datos',
        'livewire/update',
        'livewire/livewire.js',
        'livewire/livewire.min.js.map',
        'up',
    ];

    public static function esPublica(Request $request): bool
    {
        return $request->server('CPP_ENTRADA') === 'publica';
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (self::esPublica($request) && ! $request->is(...self::PERMITIDAS)) {
            abort(404);
        }

        return $next($request);
    }
}
