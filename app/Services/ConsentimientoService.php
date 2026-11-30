<?php

namespace App\Services;

use App\Models\Apoderado;
use App\Models\Consentimiento;

/**
 * Consentimiento a la política de privacidad versionada (§12).
 */
class ConsentimientoService
{
    public function __construct(private Parametros $parametros) {}

    public function versionVigente(): string
    {
        return (string) $this->parametros->get('version_politica_vigente');
    }

    public function registrar(Apoderado $apoderado): Consentimiento
    {
        $request = app()->runningInConsole() ? null : request();

        return Consentimiento::create([
            'apoderado_id' => $apoderado->id,
            'version_politica' => $this->versionVigente(),
            'aceptado_at' => now(),
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }

    public function tieneVigente(Apoderado $apoderado): bool
    {
        return $apoderado->consentimientos()->where('version_politica', $this->versionVigente())->exists();
    }
}
