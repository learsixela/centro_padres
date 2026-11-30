<?php

namespace App\Enums;

enum TipoDocumento: string
{
    case Rut = 'rut';
    case Pasaporte = 'pasaporte';
    case Otro = 'otro';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Rut => 'RUT',
            self::Pasaporte => 'Pasaporte',
            self::Otro => 'Otro',
        };
    }
}
