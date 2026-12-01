<?php

namespace App\Policies;

use App\Models\LibroCatalogo;
use App\Models\User;

/** §10: el catálogo de libros lo administra solo el administrador. */
class LibroCatalogoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, LibroCatalogo $libro): bool
    {
        return $user->esAdministrador();
    }

    public function delete(User $user, LibroCatalogo $libro): bool
    {
        return false;
    }
}
