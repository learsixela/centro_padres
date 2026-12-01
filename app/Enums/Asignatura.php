<?php

namespace App\Enums;

enum Asignatura: string
{
    case Matematicas = 'matematicas';
    case Lenguaje = 'lenguaje';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Matematicas => 'Matemáticas',
            self::Lenguaje => 'Lenguaje',
        };
    }
}
