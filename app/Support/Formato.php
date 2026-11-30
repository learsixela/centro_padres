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

    /** Documento enmascarado para pantallas: solo los últimos 3 caracteres y el DV. */
    public static function documentoEnmascarado(?string $documento): string
    {
        if ($documento === null || $documento === '') {
            return '—';
        }

        $visibles = str_contains($documento, '-') ? 5 : 3;

        return str_repeat('•', max(0, mb_strlen($documento) - $visibles)).mb_substr($documento, -$visibles);
    }

    public static function telefono(?string $telefono): string
    {
        if ($telefono === null || ! preg_match('/^\+569(\d{4})(\d{4})$/', $telefono, $m)) {
            return $telefono ?? '—';
        }

        return "+56 9 {$m[1]} {$m[2]}";
    }
}
