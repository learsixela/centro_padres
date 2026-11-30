<?php

namespace App\Policies;

use App\Models\Apoderado;
use App\Models\User;

class ApoderadoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esPersonal();
    }

    public function view(User $user, Apoderado $apoderado): bool
    {
        return $user->esPersonal() || $user->apoderado?->is($apoderado);
    }

    public function update(User $user, Apoderado $apoderado): bool
    {
        return $user->esPersonal();
    }

    public function validar(User $user, Apoderado $apoderado): bool
    {
        return $user->esPersonal();
    }

    public function enviarActivacion(User $user, Apoderado $apoderado): bool
    {
        return $user->esPersonal() && $apoderado->user_id === null;
    }

    public function delete(User $user, Apoderado $apoderado): bool
    {
        return $user->esPersonal();
    }

    public function restore(User $user, Apoderado $apoderado): bool
    {
        return $user->esPersonal();
    }

    public function forceDelete(User $user, Apoderado $apoderado): bool
    {
        return false;
    }
}
