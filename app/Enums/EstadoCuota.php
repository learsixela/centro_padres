<?php

namespace App\Enums;

enum EstadoCuota: string
{
    case Pendiente = 'pendiente';
    case Parcial = 'parcial';
    case Pagada = 'pagada';
    case Exenta = 'exenta';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Parcial => 'Pago parcial',
            self::Pagada => 'Pagada',
            self::Exenta => 'Exenta',
        };
    }
}
