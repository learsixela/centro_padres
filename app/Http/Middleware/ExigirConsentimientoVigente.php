<?php

namespace App\Http\Middleware;

use App\Services\ConsentimientoService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si cambió la versión de la política de privacidad, el apoderado debe
 * aceptarla de nuevo antes de seguir (§12).
 */
class ExigirConsentimientoVigente
{
    public function __construct(private ConsentimientoService $consentimientos) {}

    public function handle(Request $request, Closure $next): Response
    {
        $apoderado = $request->user()?->apoderado;

        if ($apoderado && ! $this->consentimientos->tieneVigente($apoderado)) {
            return redirect()->route('consentimiento');
        }

        return $next($request);
    }
}
