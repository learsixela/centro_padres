<?php

namespace App\Policies;

use App\Models\GrupoFamiliar;
use App\Models\User;

/**
 * Solo el personal accede a los grupos familiares. Los apoderados no
 * tienen cuenta: nunca ven datos en pantalla (reciben lo suyo por correo).
 */
class GrupoFamiliarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esPersonal();
    }

    public function view(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal();
    }

    public function create(User $user): bool
    {
        return $user->esPersonal();
    }

    public function update(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal();
    }

    public function agregarHijo(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal();
    }

    public function unir(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal();
    }

    public function delete(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal();
    }

    public function restore(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal();
    }

    public function forceDelete(User $user, GrupoFamiliar $grupo): bool
    {
        return false;
    }
}
