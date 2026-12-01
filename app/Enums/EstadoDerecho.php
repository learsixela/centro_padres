<?php

namespace App\Enums;

enum EstadoDerecho: string
{
    case Pendiente = 'pendiente';
    case Respondida = 'respondida';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Pendiente => 'Pendiente',
            self::Respondida => 'Respondida',
        };
    }
}
