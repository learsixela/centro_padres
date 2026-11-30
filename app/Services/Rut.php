<?php

namespace App\Services;

/**
 * RUT chileno (§8): módulo 11. Acepta `12.345.678-5`, `12345678-5`,
 * `123456785`; normaliza a `12345678-5` (sin puntos, con guion, DV en mayúscula).
 */
class Rut
{
    /** Normaliza el formato sin validar el DV. Null si no tiene forma de RUT. */
    public static function normalizar(?string $rut): ?string
    {
        if ($rut === null) {
            return null;
        }

        $limpio = strtoupper(preg_replace('/[^0-9kK]/', '', $rut) ?? '');

        if (! preg_match('/^(\d{1,9})([0-9K])$/', $limpio, $m)) {
            return null;
        }

        $cuerpo = ltrim($m[1], '0');

        if ($cuerpo === '' || strlen($cuerpo) > 8) {
            return null;
        }

        return $cuerpo.'-'.$m[2];
    }

    public static function esValido(?string $rut): bool
    {
        $normalizado = self::normalizar($rut);

        if ($normalizado === null) {
            return false;
        }

        [$cuerpo, $dv] = explode('-', $normalizado);

        return self::digitoVerificador($cuerpo) === $dv;
    }

    /** Normaliza y valida; null si no es un RUT válido. */
    public static function normalizarValido(?string $rut): ?string
    {
        return self::esValido($rut) ? self::normalizar($rut) : null;
    }

    public static function digitoVerificador(string $cuerpo): string
    {
        $suma = 0;
        $factor = 2;

        for ($i = strlen($cuerpo) - 1; $i >= 0; $i--) {
            $suma += (int) $cuerpo[$i] * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resto = 11 - ($suma % 11);

        return match ($resto) {
            11 => '0',
            10 => 'K',
            default => (string) $resto,
        };
    }

    /** Cuerpo → RUT normalizado con su DV (p. ej. para datos ficticios). */
    public static function conDigito(int $cuerpo): string
    {
        return $cuerpo.'-'.self::digitoVerificador((string) $cuerpo);
    }

    /** 12345678-5 → 12.345.678-5 (solo para mostrar). */
    public static function formatear(string $rut): string
    {
        $normalizado = self::normalizar($rut) ?? $rut;
        [$cuerpo, $dv] = array_pad(explode('-', $normalizado), 2, '');

        return number_format((int) $cuerpo, 0, ',', '.').'-'.$dv;
    }
}
