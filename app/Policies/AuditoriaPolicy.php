<?php

namespace App\Policies;

use App\Models\Auditoria;
use App\Models\User;

class AuditoriaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function view(User $user, Auditoria $auditoria): bool
    {
        return $user->esAdministrador();
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Auditoria $auditoria): bool
    {
        return false;
    }

    public function delete(User $user, Auditoria $auditoria): bool
    {
        return false;
    }
}
