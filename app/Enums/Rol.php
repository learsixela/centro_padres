<?php

namespace App\Enums;

enum Rol: string
{
    case Apoderado = 'apoderado';
    case Ejecutivo = 'ejecutivo';
    case Administrador = 'administrador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Apoderado => 'Apoderado',
            self::Ejecutivo => 'Ejecutivo',
            self::Administrador => 'Administrador',
        };
    }

    /** Roles del personal del Centro de Padres (requieren 2FA). */
    public function esPersonal(): bool
    {
        return $this !== self::Apoderado;
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->etiqueta()])->all();
    }
}
