<?php

namespace App\Policies;

use App\Models\CartItem;
use App\Models\User;

/**
 * Un usuario (o invitado) solo puede ver/actualizar/eliminar artículos
 * que pertenecen a SU PROPIO carrito. Evita que alguien manipule la URL
 * (/carrito/items/{id}) para modificar o borrar el carrito de otra
 * persona.
 *
 * `$user` es nullable a propósito: el carrito ahora es accesible sin
 * iniciar sesión (invitados), así que Laravel debe invocar esta policy
 * también cuando no hay usuario autenticado. Para un invitado, la
 * "identidad" es el token guardado en su sesión (`cart_guest_token`),
 * nunca algo que llegue en el request.
 */
class CartItemPolicy
{
    public function update(?User $user, CartItem $item): bool
    {
        return $this->esDueño($user, $item);
    }

    public function delete(?User $user, CartItem $item): bool
    {
        return $this->esDueño($user, $item);
    }

    private function esDueño(?User $user, CartItem $item): bool
    {
        if ($user) {
            return $item->cart->user_id === $user->id;
        }

        $token = session('cart_guest_token');

        return $token !== null && $item->cart->guest_token === $token;
    }
}
