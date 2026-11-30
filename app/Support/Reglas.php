<?php

namespace App\Support;

class Reglas
{
    /**
     * Regla de email para formularios (§8): `email:rfc,dns`. La verificación
     * DNS se puede desactivar (CPP_VALIDAR_DNS_EMAIL=false) para tests sin red.
     * En la importación se usa solo `email:rfc`.
     */
    public static function emailFormulario(): string
    {
        return config('cpp.validar_dns_email', true) ? 'email:rfc,dns' : 'email:rfc';
    }
}
