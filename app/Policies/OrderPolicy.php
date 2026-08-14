<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Un usuario solo puede ver SU PROPIO pedido. Evita que alguien
 * manipule la URL (/checkout/confirmacion/{order}, /orders/{order})
 * para ver el pedido de otra persona.
 */
class OrderPolicy
{
    public function view(User $user, Order $order): bool
    {
        return $order->user_id === $user->id;
    }
}
