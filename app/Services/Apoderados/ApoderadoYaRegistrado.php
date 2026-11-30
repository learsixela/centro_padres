<?php

namespace App\Services\Apoderados;

use App\Models\Apoderado;
use RuntimeException;

/**
 * El documento o el correo ya están registrados. El apoderado existente
 * NUNCA se muestra al usuario (regla 8): solo se usa en el servidor para
 * dirigir la solicitud de corrección.
 */
class ApoderadoYaRegistrado extends RuntimeException
{
    public const MENSAJE = 'Este documento ya está registrado.';

    public function __construct(public readonly ?Apoderado $existente = null)
    {
        parent::__construct(self::MENSAJE);
    }
}
