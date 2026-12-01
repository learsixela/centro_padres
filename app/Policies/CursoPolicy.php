<?php

namespace App\Policies;

use App\Models\Curso;
use App\Models\User;

/** §10: niveles/cursos 2027 y asignación masiva, solo administrador. */
class CursoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function create(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function update(User $user, Curso $curso): bool
    {
        return $user->esAdministrador();
    }

    public function delete(User $user, Curso $curso): bool
    {
        return false;
    }
}
