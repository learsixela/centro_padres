<?php

namespace App\Enums;

enum TipoSolicitud: string
{
    case CorreccionDatos = 'correccion_datos';
    case CambioApoderado = 'cambio_apoderado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::CorreccionDatos => 'Corrección de datos',
            self::CambioApoderado => 'Cambio de apoderado',
        };
    }
}
