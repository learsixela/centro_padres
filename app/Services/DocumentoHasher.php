<?php

namespace App\Services;

use App\Enums\TipoDocumento;
use RuntimeException;

/**
 * documento_hash = HMAC-SHA256("tipo:documento_normalizado", APP_HASH_KEY).
 * Permite buscar por documento sin descifrar. Usa APP_HASH_KEY, nunca APP_KEY.
 */
class DocumentoHasher
{
    /** Normaliza según el tipo; null si no es válido (RUT con DV incorrecto, etc.). */
    public function normalizar(TipoDocumento $tipo, ?string $documento): ?string
    {
        if ($documento === null) {
            return null;
        }

        if ($tipo === TipoDocumento::Rut) {
            return Rut::normalizarValido($documento);
        }

        $limpio = strtoupper(preg_replace('/[^0-9A-Za-z]/', '', $documento) ?? '');

        return strlen($limpio) >= 5 && strlen($limpio) <= 20 ? $limpio : null;
    }

    public function hash(TipoDocumento $tipo, string $documentoNormalizado): string
    {
        return hash_hmac('sha256', $tipo->value.':'.$documentoNormalizado, $this->clave());
    }

    private function clave(): string
    {
        $clave = (string) config('cpp.hash_key');

        if ($clave === '') {
            throw new RuntimeException('Falta APP_HASH_KEY. Genérala con: php artisan cpp:generar-hash-key');
        }

        return str_starts_with($clave, 'base64:') ? base64_decode(substr($clave, 7)) : $clave;
    }
}
