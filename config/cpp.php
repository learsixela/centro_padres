<?php

return [

    /*
    | Clave HMAC para `documento_hash` de apoderados. Distinta de APP_KEY:
    | permite rotar APP_KEY sin perder la búsqueda por documento.
    */
    'hash_key' => env('APP_HASH_KEY'),

    /*
    | Responsable del tratamiento de datos (Ley 19.628 / 21.719).
    */
    'responsable' => [
        'nombre' => env('CPP_RESPONSABLE_NOMBRE', 'Centro de Padres y Apoderados'),
        'email' => env('CPP_RESPONSABLE_EMAIL', 'contacto@centro-padres.example'),
    ],

    /*
    | Validación DNS del dominio del correo en formularios (§8). Solo se
    | desactiva en tests, que no tienen red.
    */
    /*
    | Verificación en dos pasos obligatoria para el personal (§12). Con
    | false no se pide el código al entrar ni se obliga a configurarlo.
    | Solo para uso local en un equipo de confianza: en producción, true.
    */
    'exigir_dos_factores' => (bool) env('CPP_EXIGIR_2FA', true),

    /*
    | Sembrar usuarios y familias ficticias de demostración (solo con
    | APP_ENV=local). En una instalación de uso real: false.
    */
    'datos_demo' => (bool) env('CPP_DATOS_DEMO', true),

    'validar_dns_email' => (bool) env('CPP_VALIDAR_DNS_EMAIL', true),

    'backup' => [
        'age_recipient' => env('BACKUP_AGE_RECIPIENT'),
        'retencion_dias' => (int) env('BACKUP_RETENTION_DAYS', 30),
    ],

];
