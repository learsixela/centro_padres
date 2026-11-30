<?php

namespace App\Policies;

use App\Models\SolicitudCorreccion;
use App\Models\User;

/** Las solicitudes de corrección y cambio de apoderado las resuelve un administrador (§5). */
class SolicitudCorreccionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function view(User $user, SolicitudCorreccion $solicitud): bool
    {
        return $user->esAdministrador();
    }

    public function resolver(User $user, SolicitudCorreccion $solicitud): bool
    {
        return $user->esAdministrador();
    }
}
