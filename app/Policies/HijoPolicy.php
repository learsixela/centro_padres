<?php

namespace App\Policies;

use App\Models\Hijo;
use App\Models\User;

class HijoPolicy
{
    public function view(User $user, Hijo $hijo): bool
    {
        if ($user->esPersonal()) {
            return true;
        }

        $grupo = $hijo->grupoFamiliar;

        return $grupo !== null && (bool) $user->apoderado?->perteneceAGrupo($grupo);
    }

    /** Editar nombre, nivel y curso: solo el personal (§5). */
    public function update(User $user, Hijo $hijo): bool
    {
        return $user->esPersonal();
    }

    public function delete(User $user, Hijo $hijo): bool
    {
        return $user->esPersonal();
    }

    public function restore(User $user, Hijo $hijo): bool
    {
        return $user->esPersonal();
    }

    public function forceDelete(User $user, Hijo $hijo): bool
    {
        return false;
    }
}
