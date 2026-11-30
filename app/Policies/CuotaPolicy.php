<?php

namespace App\Policies;

use App\Models\Cuota;
use App\Models\User;

class CuotaPolicy
{
    public function view(User $user, Cuota $cuota): bool
    {
        return $user->esPersonal();
    }

    /** §3: solo un administrador marca una cuota como exenta, con motivo. */
    public function exentar(User $user, Cuota $cuota): bool
    {
        return $user->esAdministrador();
    }

    public function delete(User $user, Cuota $cuota): bool
    {
        return false;
    }
}
