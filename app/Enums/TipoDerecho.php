<?php

namespace App\Enums;

/** Derechos del titular (Ley 19.628 modificada por la Ley 21.719). */
enum TipoDerecho: string
{
    case Acceso = 'acceso';
    case Rectificacion = 'rectificacion';
    case Supresion = 'supresion';
    case Oposicion = 'oposicion';
    case Portabilidad = 'portabilidad';
    case Bloqueo = 'bloqueo';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Acceso => 'Acceso',
            self::Rectificacion => 'Rectificación',
            self::Supresion => 'Supresión',
            self::Oposicion => 'Oposición',
            self::Portabilidad => 'Portabilidad',
            self::Bloqueo => 'Bloqueo',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Acceso => 'Saber qué datos tuyos tenemos (te los enviamos por correo).',
            self::Rectificacion => 'Corregir datos inexactos o desactualizados.',
            self::Supresion => 'Que eliminemos tus datos personales (los montos se conservan por obligación contable).',
            self::Oposicion => 'Oponerte a un tratamiento determinado de tus datos.',
            self::Portabilidad => 'Recibir tus datos en un formato estructurado (JSON).',
            self::Bloqueo => 'Suspender temporalmente el tratamiento de tus datos.',
        };
    }

    /** Derechos cuya respuesta puede adjuntar los datos del titular. */
    public function admiteDatos(): bool
    {
        return $this === self::Acceso || $this === self::Portabilidad;
    }
}
