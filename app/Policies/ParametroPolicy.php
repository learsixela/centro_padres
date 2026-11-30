<?php

namespace App\Policies;

use App\Models\Parametro;
use App\Models\User;

class ParametroPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, ?Parametro $parametro = null): bool
    {
        return $user->esAdministrador();
    }
}
