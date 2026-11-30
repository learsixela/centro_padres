<?php

namespace App\Policies;

use App\Models\AnioEscolar;
use App\Models\User;

class AnioEscolarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esPersonal();
    }

    public function create(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, AnioEscolar $anio): bool
    {
        return $user->esAdministrador();
    }

    public function delete(User $user, AnioEscolar $anio): bool
    {
        return false;
    }
}
