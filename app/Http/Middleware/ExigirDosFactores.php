<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ejecutivos y administradores deben tener 2FA confirmado para usar el panel.
 */
class ExigirDosFactores
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->requiereConfigurarDosFactores()) {
            return redirect()
                ->route('seguridad.dos-factores')
                ->with('status', 'Para acceder al panel debes activar la verificación en dos pasos.');
        }

        return $next($request);
    }
}
