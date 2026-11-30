<?php

namespace App\Rules;

use App\Services\Telefono;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Móvil chileno: 9XXXXXXXX, 569XXXXXXXX o +569XXXXXXXX (§8). */
class TelefonoChileno implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Telefono::normalizar($value) === null) {
            $fail('El teléfono debe ser un celular chileno, por ejemplo 9 1234 5678.');
        }
    }
}
