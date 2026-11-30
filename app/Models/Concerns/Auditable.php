<?php

namespace App\Models\Concerns;

use App\Observers\AuditableObserver;

/**
 * Registra en la tabla `auditoria` las altas, cambios, eliminaciones y
 * restauraciones del modelo. Los campos cifrados u ocultos nunca se
 * registran con su valor: solo se indica "modificado".
 *
 * Un modelo puede declarar:
 *  - `protected array $auditarExcluir = [...]`: atributos que no se auditan.
 *  - `protected array $auditarEnmascarar = [...]`: datos personales en claro
 *    (nombre, email…) que se registran solo como "modificado" (regla 9).
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::observe(AuditableObserver::class);
    }

    /** @return list<string> */
    public function atributosNoAuditados(): array
    {
        return array_merge(
            ['created_at', 'updated_at', 'deleted_at', 'deleted_by', 'delete_reason', 'ultimo_acceso_at', 'remember_token'],
            property_exists($this, 'auditarExcluir') ? $this->auditarExcluir : [],
        );
    }

    /**
     * Atributos cuyo valor jamás se escribe en la auditoría: los que tienen
     * cast `encrypted*` y los ocultos (contraseña, secretos 2FA…).
     *
     * @return list<string>
     */
    public function atributosEnmascarados(): array
    {
        $cifrados = collect($this->getCasts())
            ->filter(fn ($cast) => is_string($cast) && str_starts_with($cast, 'encrypted'))
            ->keys()
            ->all();

        $personales = property_exists($this, 'auditarEnmascarar') ? $this->auditarEnmascarar : [];

        return array_values(array_unique(array_merge($cifrados, $this->getHidden(), $personales)));
    }
}
