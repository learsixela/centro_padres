<?php

namespace App\Policies;

use App\Models\GrupoFamiliar;
use App\Models\User;

/**
 * Un apoderado solo ve los grupos donde tiene un vínculo vigente (regla 7
 * de CLAUDE.md). El personal ve y gestiona todos.
 */
class GrupoFamiliarPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esPersonal();
    }

    public function view(User $user, GrupoFamiliar $grupo): bool
    {
        if ($user->esPersonal()) {
            return true;
        }

        return ! $grupo->trashed() && (bool) $user->apoderado?->perteneceAGrupo($grupo);
    }

    public function create(User $user): bool
    {
        return $user->esPersonal();
    }

    public function update(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal();
    }

    /** Agregar un hijo: el propio apoderado o el personal. */
    public function agregarHijo(User $user, GrupoFamiliar $grupo): bool
    {
        return $user->esPersonal() || $this->view($user, $grupo);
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
