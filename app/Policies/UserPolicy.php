<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function view(User $user, User $modelo): bool
    {
        return $user->esAdministrador() || $user->is($modelo);
    }

    public function create(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, User $modelo): bool
    {
        return $user->esAdministrador();
    }

    /** Cambiar rol o activar/desactivar. Un admin no puede quitarse a sí mismo el acceso. */
    public function cambiarAcceso(User $user, User $modelo): bool
    {
        return $user->esAdministrador() && ! $user->is($modelo);
    }

    /** Los usuarios no se borran desde la app: se desactivan. */
    public function delete(User $user, User $modelo): bool
    {
        return false;
    }

    public function forceDelete(User $user, User $modelo): bool
    {
        return false;
    }
}
