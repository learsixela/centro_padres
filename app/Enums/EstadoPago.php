<?php

namespace App\Enums;

enum EstadoPago: string
{
    case PorConfirmar = 'por_confirmar';
    case Confirmado = 'confirmado';
    case Rechazado = 'rechazado';

    public function etiqueta(): string
    {
        return match ($this) {
            self::PorConfirmar => 'Por confirmar',
            self::Confirmado => 'Confirmado',
            self::Rechazado => 'Rechazado',
        };
    }
}
