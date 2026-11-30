<?php

namespace App\Services;

use App\Enums\TipoDocumento;
use App\Models\Apoderado;
use Illuminate\Support\Collection;

/**
 * Identificación en formularios públicos (los apoderados no tienen cuenta).
 *
 * La llave es el correo registrado: toda respuesta con datos se envía SOLO
 * a ese correo, nunca se muestra en pantalla. Si el apoderado tiene un
 * documento registrado, además debe coincidir (los importados aún no lo
 * tienen: basta el correo).
 */
class IdentificacionApoderadoService
{
    public function __construct(private DocumentoHasher $hasher) {}

    /** @return Collection<int, Apoderado> apoderados vigentes que calzan */
    public function identificar(string $email, ?TipoDocumento $tipo = null, ?string $documento = null): Collection
    {
        $email = mb_strtolower(trim($email));

        if ($email === '') {
            return collect();
        }

        $hash = null;
        if ($tipo && $documento !== null && trim($documento) !== '') {
            $normalizado = $this->hasher->normalizar($tipo, $documento);
            $hash = $normalizado ? $this->hasher->hash($tipo, $normalizado) : '';
        }

        return Apoderado::query()
            ->where('email', $email)
            ->get()
            ->filter(fn (Apoderado $a) => $a->documento_hash === null
                || ($hash !== null && $hash !== '' && hash_equals($a->documento_hash, $hash)))
            ->values();
    }

    /** Grupos familiares vigentes de los apoderados identificados. */
    public function grupos(Collection $apoderados): Collection
    {
        return $apoderados->flatMap(fn (Apoderado $a) => $a->gruposIds())->unique()->values();
    }
}
