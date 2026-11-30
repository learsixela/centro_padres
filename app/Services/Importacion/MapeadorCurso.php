<?php

namespace App\Services\Importacion;

use App\Support\Texto;

/**
 * Curso 2026 en texto libre → código de nivel y nombre de fantasía (§9.2.3).
 * Tolerante a espacios dobles, "°"/"º" y mayúsculas.
 */
class MapeadorCurso
{
    /**
     * @return array{nivel: ?string, nombre: string} nivel null = no reconocido
     */
    public function mapear(string $curso): array
    {
        $texto = Texto::limpiar($curso);

        if (preg_match('/^green\b/iu', $texto)) {
            return ['nivel' => 'PK', 'nombre' => $texto];
        }

        if (preg_match('/^pre\s*-?\s*k[ií]nder\b/iu', $texto)) {
            return ['nivel' => 'PK', 'nombre' => $texto];
        }

        if (preg_match('/^k[ií]nder\b/iu', $texto)) {
            return ['nivel' => 'K', 'nombre' => $texto];
        }

        if (preg_match('/^(\d{1,2})\s*[°º]?\s*(.*)$/u', $texto, $m)) {
            $numero = (int) $m[1];

            if ($numero < 1 || $numero > 12) {
                return ['nivel' => null, 'nombre' => $texto];
            }

            return ['nivel' => (string) $numero, 'nombre' => $this->nombreFantasia($m[2])];
        }

        return ['nivel' => null, 'nombre' => $texto];
    }

    private function nombreFantasia(string $resto): string
    {
        $nombre = preg_replace('/\b(b[aá]sico|medio)\b/iu', ' ', $resto) ?? $resto;
        // Letra de sección suelta ("3° Básico A Oak" → "Oak").
        $nombre = preg_replace('/(?<!\S)[A-Za-z](?!\S)/u', ' ', $nombre) ?? $nombre;

        return Texto::limpiar($nombre);
    }
}
