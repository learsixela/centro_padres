<?php

namespace App\Policies;

use App\Models\SolicitudDerecho;
use App\Models\User;

/** §10: la bandeja de solicitudes de derechos es del administrador. */
class SolicitudDerechoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esAdministrador();
    }

    public function view(User $user, SolicitudDerecho $solicitud): bool
    {
        return $user->esAdministrador();
    }

    public function responder(User $user, SolicitudDerecho $solicitud): bool
    {
        return $user->esAdministrador();
    }
}
