<?php

namespace App\Policies;

use App\Models\Pago;
use App\Models\User;

/** §5: el personal registra, valida y devuelve; solo el administrador anula. */
class PagoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esPersonal();
    }

    public function view(User $user, Pago $pago): bool
    {
        return $user->esPersonal();
    }

    public function create(User $user): bool
    {
        return $user->esPersonal();
    }

    public function confirmar(User $user, Pago $pago): bool
    {
        return $user->esPersonal();
    }

    public function rechazar(User $user, Pago $pago): bool
    {
        return $user->esPersonal();
    }

    public function devolver(User $user, Pago $pago): bool
    {
        return $user->esPersonal();
    }

    public function anular(User $user, Pago $pago): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, Pago $pago): bool
    {
        return false;
    }

    public function delete(User $user, Pago $pago): bool
    {
        return false;
    }
}
