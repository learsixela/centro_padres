<?php

namespace App\Support;

class Formato
{
    /** 12000 → "$12.000". Los montos siempre son pesos enteros. */
    public static function pesos(int $monto): string
    {
        $signo = $monto < 0 ? '-' : '';

        return $signo.'$'.number_format(abs($monto), 0, ',', '.');
    }
}
