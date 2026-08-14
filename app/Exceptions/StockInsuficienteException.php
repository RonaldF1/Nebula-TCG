<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando no hay stock disponible para agregar un producto al
 * carrito (stock = 0). Cuando SÍ hay algo de stock pero menos de lo
 * pedido, CartService no lanza excepción: ajusta la cantidad al máximo
 * disponible y lo reporta en el resultado, para no interrumpir la
 * experiencia del usuario por una diferencia de unidades.
 */
class StockInsuficienteException extends RuntimeException
{
    /**
     * Construye el mensaje a partir de la lista de problemas que
     * devuelve CheckoutService::validarStock() — uno o más productos
     * del carrito ya no tienen suficiente stock al momento de pagar
     * (p. ej. otro comprador se llevó las últimas unidades mientras el
     * usuario actual llenaba el checkout).
     *
     * @param  array<int, array{producto: \App\Models\Producto, solicitado: int, disponible: int}>  $problemas
     */
    public static function porProductos(array $problemas): self
    {
        $detalle = collect($problemas)
            ->map(fn (array $p) => "«{$p['producto']->nombre}» (quedan {$p['disponible']}, tenías {$p['solicitado']} en el carrito)")
            ->implode(', ');

        return new self("Algunos productos de tu carrito ya no tienen suficiente stock: {$detalle}. Ajusta las cantidades e intenta de nuevo.");
    }
}
