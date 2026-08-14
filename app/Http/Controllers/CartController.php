<?php

namespace App\Http\Controllers;

use App\Exceptions\StockInsuficienteException;
use App\Http\Requests\Cart\AddCartItemRequest;
use App\Http\Requests\Cart\UpdateCartItemRequest;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Producto;
use App\Services\CartService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly CartService $carritos)
    {
    }

    /**
     * GET /carrito — página del carrito de quien está navegando (usuario
     * autenticado o invitado; ambos pueden verlo sin iniciar sesión).
     */
    public function index(Request $request): View
    {
        $cart = $this->carritos->resolverCarritoActual($request->user());
        $cart->load(['items' => fn ($q) => $q->orderByDesc('id'), 'items.producto.categoria']);

        return view('carrito.index', [
            'cart' => $cart,
            'resumen' => $this->carritos->resumen($cart),
        ]);
    }

    /**
     * POST /carrito/items/{producto} — agrega un producto al carrito.
     *
     * El precio NUNCA viene del request: solo la cantidad. El producto
     * se resuelve por su ID real desde la base de datos (route model
     * binding), por lo que no hay forma de "inventar" un producto o
     * precio desde el navegador.
     */
    public function store(AddCartItemRequest $request, Producto $producto): RedirectResponse|JsonResponse
    {
        $cart = $this->carritos->resolverCarritoActual($request->user());

        try {
            $resultado = $this->carritos->agregarProducto($cart, $producto, $request->cantidadSolicitada());
        } catch (StockInsuficienteException $e) {
            return $this->responder($request, $cart, ok: false, mensaje: $e->getMessage(), estado: 422);
        }

        $mensaje = $resultado['ajustado']
            ? "«{$producto->nombre}» se agregó, pero la cantidad se ajustó al stock disponible."
            : "«{$producto->nombre}» se agregó al carrito.";

        return $this->responder($request, $cart, ok: true, mensaje: $mensaje);
    }

    /**
     * PATCH /carrito/items/{item} — cambia la cantidad de una línea.
     */
    public function update(UpdateCartItemRequest $request, CartItem $item): RedirectResponse|JsonResponse
    {
        $this->authorize('update', $item);

        $nombre = $item->producto->nombre;
        $cart = $item->cart;

        try {
            $resultado = $this->carritos->actualizarCantidad($item, (int) $request->validated('cantidad'));
        } catch (StockInsuficienteException $e) {
            return $this->responder($request, $cart, ok: false, mensaje: $e->getMessage(), estado: 422);
        }

        $mensaje = $resultado['ajustado']
            ? "La cantidad de «{$nombre}» se ajustó al stock disponible."
            : "Cantidad de «{$nombre}» actualizada.";

        return $this->responder($request, $cart, ok: true, mensaje: $mensaje);
    }

    /**
     * DELETE /carrito/items/{item} — elimina una línea del carrito.
     */
    public function destroy(Request $request, CartItem $item): RedirectResponse|JsonResponse
    {
        $this->authorize('delete', $item);

        $nombre = $item->producto->nombre;
        $cart = $item->cart;

        $this->carritos->eliminarProducto($item);

        return $this->responder($request, $cart, ok: true, mensaje: "«{$nombre}» se eliminó del carrito.");
    }

    /**
     * DELETE /carrito — vacía el carrito completo.
     */
    public function clear(Request $request): RedirectResponse|JsonResponse
    {
        $cart = $this->carritos->resolverCarritoActual($request->user());
        $this->carritos->vaciar($cart);

        return $this->responder($request, $cart, ok: true, mensaje: 'El carrito se vació correctamente.');
    }

    /**
     * Respuesta única para todas las acciones: JSON para peticiones AJAX
     * (así el frontend actualiza el DOM sin recargar), o redirect con
     * mensaje flash para peticiones normales (fallback sin JS).
     */
    private function responder(Request $request, Cart $cart, bool $ok, string $mensaje, int $estado = 200): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson() || $request->ajax()) {
            $cart->load('items.producto');

            return response()->json([
                'ok' => $ok,
                'mensaje' => $mensaje,
                'resumen' => $this->carritos->resumen($cart),
                'items' => $cart->items->map(fn (CartItem $item) => [
                    'id' => $item->id,
                    'producto_id' => $item->producto_id,
                    'nombre' => $item->producto->nombre,
                    'cantidad' => $item->cantidad,
                    'stock' => $item->producto->stock,
                    'precio_unitario' => (float) $item->producto->precio,
                    'subtotal' => $item->subtotal,
                    'excede_stock' => $item->excede_stock,
                ]),
            ], $estado);
        }

        return back()->with($ok ? 'success' : 'error', $mensaje);
    }
}
