<?php

namespace App\Enums;

/**
 * Roles de usuario. Solo existen cuentas para el personal del Centro de
 * Padres: los apoderados no tienen cuenta ni contraseña (decisión del PO,
 * ver docs/DECISIONES.md).
 */
enum Rol: string
{
    case Ejecutivo = 'ejecutivo';
    case Administrador = 'administrador';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Ejecutivo => 'Ejecutivo',
            self::Administrador => 'Administrador',
        };
    }

    /** Todos los roles son del personal (requieren 2FA). */
    public function esPersonal(): bool
    {
        return true;
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->etiqueta()])->all();
    }
}
