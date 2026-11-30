<?php

namespace App\Support;

use Illuminate\Support\Str;

class Texto
{
    /** Recorta y colapsa espacios (incluye espacios no separables). */
    public static function limpiar(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }

        $texto = str_replace("\u{00A0}", ' ', (string) $valor);

        return trim(preg_replace('/\s+/u', ' ', $texto) ?? '');
    }

    /** Clave de comparación: minúsculas, sin tildes, espacios colapsados. */
    public static function clave(mixed $valor): string
    {
        return Str::lower(Str::ascii(self::limpiar($valor)));
    }
}
