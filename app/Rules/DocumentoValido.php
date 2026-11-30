<?php

namespace App\Rules;

use App\Enums\TipoDocumento;
use App\Services\DocumentoHasher;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** RUT con módulo 11, o pasaporte/otro alfanumérico de 5 a 20 caracteres. */
class DocumentoValido implements ValidationRule
{
    public function __construct(private ?TipoDocumento $tipo) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $tipo = $this->tipo ?? TipoDocumento::Rut;

        if (app(DocumentoHasher::class)->normalizar($tipo, (string) $value) === null) {
            $fail($tipo === TipoDocumento::Rut ? 'El RUT no es válido.' : 'El documento no es válido.');
        }
    }
}
