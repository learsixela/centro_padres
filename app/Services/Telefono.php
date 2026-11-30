<?php

namespace App\Services;

/**
 * Teléfono móvil chileno (§8): normaliza a `+569XXXXXXXX`. Acepta 9 dígitos
 * que empiezan con 9, 11 dígitos que empiezan con 569, con o sin `+`,
 * espacios, guiones o paréntesis. Lo demás se rechaza.
 */
class Telefono
{
    public static function normalizar(mixed $telefono): ?string
    {
        if ($telefono === null || $telefono === '') {
            return null;
        }

        // Excel puede entregar el número como float (912345678.0).
        if (is_float($telefono) || is_int($telefono)) {
            $telefono = number_format((float) $telefono, 0, '', '');
        }

        $texto = trim((string) $telefono);

        if (preg_match('/[^0-9+\s().\-]/', $texto)) {
            return null;
        }

        $digitos = preg_replace('/\D/', '', $texto) ?? '';

        if (strlen($digitos) === 9 && str_starts_with($digitos, '9')) {
            return '+56'.$digitos;
        }

        if (strlen($digitos) === 11 && str_starts_with($digitos, '569')) {
            return '+'.$digitos;
        }

        return null;
    }

    /**
     * Para la importación: el campo puede traer dos números ("9 1234 5678 /
     * 9 8765 4321"). Devuelve el primero que se pueda normalizar.
     */
    public static function primeroValido(mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if (is_float($valor) || is_int($valor)) {
            return self::normalizar($valor);
        }

        $directo = self::normalizar($valor);
        if ($directo !== null) {
            return $directo;
        }

        $partes = preg_split('/\s*(?:[\/,;|]|\by\b|\bo\b)\s*/iu', (string) $valor) ?: [];

        foreach ($partes as $parte) {
            if (($normalizado = self::normalizar($parte)) !== null) {
                return $normalizado;
            }
        }

        return null;
    }
}
