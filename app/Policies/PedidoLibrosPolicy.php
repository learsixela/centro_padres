<?php

namespace App\Policies;

use App\Models\PedidoLibros;
use App\Models\User;

/** §5: el personal compra en nombre del apoderado, registra pagos, entrega y anula con motivo. */
class PedidoLibrosPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->esPersonal();
    }

    public function view(User $user, PedidoLibros $pedido): bool
    {
        return $user->esPersonal();
    }

    public function create(User $user): bool
    {
        return $user->esPersonal();
    }

    public function entregar(User $user, PedidoLibros $pedido): bool
    {
        return $user->esPersonal();
    }

    public function anular(User $user, PedidoLibros $pedido): bool
    {
        return $user->esPersonal();
    }

    public function update(User $user, PedidoLibros $pedido): bool
    {
        return false;
    }

    public function delete(User $user, PedidoLibros $pedido): bool
    {
        return false;
    }
}
