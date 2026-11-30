<?php

namespace App\Enums;

enum EstadoApoderado: string
{
    case Importado = 'importado';
    case PendienteValidacion = 'pendiente_validacion';
    case Activo = 'activo';
    case Inactivo = 'inactivo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Importado => 'Importado',
            self::PendienteValidacion => 'Pendiente de validación',
            self::Activo => 'Activo',
            self::Inactivo => 'Inactivo',
        };
    }
}
