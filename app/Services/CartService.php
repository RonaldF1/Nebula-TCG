<?php

namespace App\Services;

use App\Exceptions\StockInsuficienteException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Toda la lógica de negocio del carrito vive aquí: crear/obtener el
 * carrito de un usuario, agregar/actualizar/eliminar líneas, y calcular
 * subtotal, impuestos, envío y total. Los controladores y las vistas NO
 * deben repetir estas fórmulas ni tocar `cart_items` directamente.
 *
 * Regla de oro: el precio de cada línea SIEMPRE se lee en vivo desde
 * `Producto::$precio` (base de datos). Nunca se recibe ni se confía en un
 * precio enviado desde el navegador.
 */
class CartService
{
    /**
     * Punto de entrada único para obtener "el carrito de quien está
     * navegando ahora mismo" — usuario autenticado o invitado.
     *
     * Un usuario autenticado siempre tiene su carrito persistido en BD
     * (`carts.user_id`). Un invitado tiene un carrito identificado por
     * un token opaco guardado en su sesión (`cart_guest_token`) — nunca
     * se confía en nada que venga del request para identificarlo, solo
     * en la sesión del servidor.
     *
     * Si un invitado con productos en su carrito de sesión inicia
     * sesión, esos productos se fusionan automáticamente aquí mismo, la
     * primera vez que se resuelve su carrito ya autenticado.
     */
    public function resolverCarritoActual(?User $user): Cart
    {
        if (! $user) {
            return $this->obtenerCarritoInvitado();
        }

        $cart = Cart::firstOrCreate(['user_id' => $user->id]);
        $this->fusionarCarritoInvitadoSiCorresponde($user, $cart);

        return $cart;
    }

    /**
     * Carrito del invitado actual, identificado por el token guardado en
     * su sesión. Si no tiene uno todavía (o el que tenía ya no existe),
     * se genera un token nuevo y se crea el carrito.
     */
    private function obtenerCarritoInvitado(): Cart
    {
        $token = session('cart_guest_token');

        if ($token) {
            $cart = Cart::where('guest_token', $token)->first();

            if ($cart) {
                return $cart;
            }
        }

        $token = (string) Str::uuid();
        session(['cart_guest_token' => $token]);

        return Cart::create(['guest_token' => $token]);
    }

    /**
     * Si el usuario que acaba de autenticarse todavía tiene un token de
     * carrito de invitado en su sesión, fusiona esas líneas dentro de su
     * carrito persistido (sumando cantidades, respetando stock/tope, sin
     * duplicar productos) y elimina el carrito de invitado. Es un no-op
     * si no hay token en sesión o si ese carrito de invitado ya no existe.
     */
    private function fusionarCarritoInvitadoSiCorresponde(User $user, Cart $cartUsuario): void
    {
        $token = session('cart_guest_token');

        if (! $token) {
            return;
        }

        // El token es de un solo uso: se olvida apenas se procesa, así
        // no se reintenta la fusión en cada request futuro.
        session()->forget('cart_guest_token');

        $carritoInvitado = Cart::where('guest_token', $token)->first();

        if (! $carritoInvitado || $carritoInvitado->id === $cartUsuario->id) {
            return;
        }

        $carritoInvitado->load('items.producto');

        foreach ($carritoInvitado->items as $itemInvitado) {
            $producto = $itemInvitado->producto;
            $itemUsuario = $cartUsuario->items()->where('producto_id', $itemInvitado->producto_id)->first();

            $cantidadPrevia = $itemUsuario->cantidad ?? 0;
            $cantidadDeseada = $cantidadPrevia + $itemInvitado->cantidad;

            $tope = min($producto->stock, config('cart.max_quantity_per_item'));
            $cantidadFinal = min($cantidadDeseada, max($tope, 0));

            if ($cantidadFinal < 1) {
                // Ya no hay stock para esta línea: se descarta en vez de
                // dejar una cantidad inválida en el carrito fusionado.
                continue;
            }

            if ($itemUsuario) {
                $itemUsuario->update(['cantidad' => $cantidadFinal]);
            } else {
                $cartUsuario->items()->create([
                    'producto_id' => $itemInvitado->producto_id,
                    'cantidad' => $cantidadFinal,
                ]);
            }
        }

        $carritoInvitado->delete();
    }

    /**
     * Cantidad total de artículos en el carrito de quien está navegando
     * (usuario o invitado), para el badge del navbar. No crea un
     * carrito nuevo solo para contar.
     */
    public function contarArticulos(?User $user): int
    {
        if ($user) {
            return (int) CartItem::whereHas('cart', fn ($q) => $q->where('user_id', $user->id))->sum('cantidad');
        }

        $token = session('cart_guest_token');

        if (! $token) {
            return 0;
        }

        return (int) CartItem::whereHas('cart', fn ($q) => $q->where('guest_token', $token))->sum('cantidad');
    }

    /**
     * Agrega un producto al carrito (o incrementa la cantidad si ya
     * estaba). La cantidad final nunca supera el stock disponible ni el
     * límite de sensatez configurado.
     *
     * @return array{item: CartItem, ajustado: bool}
     */
    public function agregarProducto(Cart $cart, Producto $producto, int $cantidad): array
    {
        if ($cantidad < 1) {
            throw new InvalidArgumentException('La cantidad debe ser al menos 1.');
        }

        if ($producto->stock < 1) {
            throw new StockInsuficienteException("«{$producto->nombre}» no tiene stock disponible en este momento.");
        }

        $item = $cart->items()->where('producto_id', $producto->id)->first();
        $cantidadPrevia = $item->cantidad ?? 0;
        $cantidadDeseada = $cantidadPrevia + $cantidad;

        $tope = min($producto->stock, config('cart.max_quantity_per_item'));
        $cantidadFinal = min($cantidadDeseada, $tope);

        if ($item) {
            $item->update(['cantidad' => $cantidadFinal]);
        } else {
            $item = $cart->items()->create([
                'producto_id' => $producto->id,
                'cantidad' => $cantidadFinal,
            ]);
        }

        return [
            'item' => $item->fresh('producto'),
            'ajustado' => $cantidadFinal < $cantidadDeseada,
        ];
    }

    /**
     * Cambia la cantidad de una línea del carrito a un valor absoluto.
     *
     * @return array{item: CartItem, ajustado: bool}
     */
    public function actualizarCantidad(CartItem $item, int $cantidad): array
    {
        if ($cantidad < 1) {
            throw new InvalidArgumentException('La cantidad debe ser al menos 1.');
        }

        $producto = $item->producto;
        $tope = min($producto->stock, config('cart.max_quantity_per_item'));
        $cantidadFinal = min($cantidad, max($tope, 0));

        if ($cantidadFinal < 1) {
            // Sin stock: se elimina la línea en vez de dejar una cantidad inválida.
            $item->delete();
            throw new StockInsuficienteException("«{$producto->nombre}» ya no tiene stock disponible y se quitó del carrito.");
        }

        $item->update(['cantidad' => $cantidadFinal]);

        return [
            'item' => $item->fresh('producto'),
            'ajustado' => $cantidadFinal < $cantidad,
        ];
    }

    public function eliminarProducto(CartItem $item): void
    {
        $item->delete();
    }

    public function vaciar(Cart $cart): void
    {
        $cart->items()->delete();
    }

    /**
     * Cálculo centralizado: subtotal, impuestos, envío y total.
     * Única fuente de verdad para estas fórmulas en todo el proyecto.
     *
     * @return array{
     *     subtotal: float, impuesto: float, envio: float, total: float,
     *     cantidad_articulos: int, tax_rate: float, envio_gratis_restante: float
     * }
     */
    public function resumen(Cart $cart): array
    {
        $cart->loadMissing('items.producto');

        $subtotal = round(
            $cart->items->sum(fn (CartItem $item) => $item->cantidad * (float) $item->producto->precio),
            2
        );

        $tasaImpuesto = (float) config('cart.tax_rate');
        $impuesto = round($subtotal * $tasaImpuesto, 2);

        $umbralEnvioGratis = (float) config('cart.free_shipping_threshold');
        $envioEstandar = (float) config('cart.shipping_flat');

        $envio = $subtotal <= 0
            ? 0.0
            : ($subtotal >= $umbralEnvioGratis ? 0.0 : $envioEstandar);

        $total = round($subtotal + $impuesto + $envio, 2);

        return [
            'subtotal' => $subtotal,
            'impuesto' => $impuesto,
            'envio' => $envio,
            'total' => $total,
            'cantidad_articulos' => (int) $cart->items->sum('cantidad'),
            'tax_rate' => $tasaImpuesto,
            'envio_gratis_restante' => max(0, round($umbralEnvioGratis - $subtotal, 2)),
        ];
    }
}
