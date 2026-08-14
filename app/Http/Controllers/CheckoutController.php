<?php

namespace App\Http\Controllers;

use App\Exceptions\CarritoVacioException;
use App\Exceptions\GatewayNoConfiguradoException;
use App\Exceptions\PedidoEnProcesoException;
use App\Exceptions\StockInsuficienteException;
use App\Http\Requests\Checkout\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly CartService $carritos,
        private readonly CheckoutService $checkout,
    ) {
    }

    /**
     * GET /checkout — pantalla real de checkout (reemplaza el
     * placeholder temporal que solo redirigía al carrito). Requiere
     * sesión iniciada (middleware `auth` en routes/web.php) y un
     * carrito con al menos un producto.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $cart = $this->carritos->resolverCarritoActual($request->user());
        $cart->load(['items' => fn ($q) => $q->orderByDesc('id'), 'items.producto.categoria']);

        if ($cart->items->isEmpty()) {
            return redirect()->route('carrito.index')->with('info', 'Tu carrito está vacío: agrega productos antes de pagar.');
        }

        $user = $request->user();

        return view('checkout.index', [
            'cart' => $cart,
            'resumen' => $this->carritos->resumen($cart),
            'user' => $user,
            // Se genera uno nuevo cada vez que se carga la página. Como
            // va como campo oculto del formulario, dos clics sobre el
            // mismo "Pagar ahora" (misma carga de página) siempre viajan
            // con la MISMA clave -> CheckoutService detecta el segundo
            // envío y no crea un pedido duplicado.
            'idempotencyKey' => (string) Str::uuid(),
            'stripeConfigurado' => (bool) config('services.stripe.secret'),
            'paypalConfigurado' => (bool) config('services.paypal.client_secret'),
        ]);
    }

    /**
     * POST /checkout — valida los datos de entrega, vuelve a comprobar
     * stock y recalcula los totales en el servidor, crea
     * Order+OrderItems+Payment ("pendiente") y redirige al comprador a
     * la pasarela elegida (Stripe Checkout / PayPal) para que pague
     * ahí. La tarjeta NUNCA se recibe en este servidor.
     */
    public function process(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->carritos->resolverCarritoActual($request->user());

        try {
            $resultado = $this->checkout->iniciarPago(
                user: $request->user(),
                cart: $cart,
                datosEntrega: $request->datosEntrega(),
                metodoPago: $request->validated('metodo_pago'),
                idempotencyKey: $request->validated('idempotency_key'),
                successUrl: route('checkout.exito'),
                cancelUrl: route('checkout.cancelado'),
            );
        } catch (CarritoVacioException $e) {
            return redirect()->route('carrito.index')->with('info', $e->getMessage());
        } catch (StockInsuficienteException $e) {
            return redirect()->route('carrito.index')->with('error', $e->getMessage());
        } catch (GatewayNoConfiguradoException $e) {
            return redirect()->route('checkout.index')->with('error', $e->getMessage());
        } catch (PedidoEnProcesoException $e) {
            return redirect()->route('checkout.index')->with('info', $e->getMessage());
        }

        return redirect()->away($resultado['url_redireccion']);
    }

    /**
     * GET /checkout/confirmacion/{order} — "¡Compra realizada con
     * éxito!". Solo el dueño del pedido puede verla (OrderPolicy), y
     * solo tiene sentido si el pedido efectivamente está pagado.
     */
    public function confirmacion(Order $order): View|RedirectResponse
    {
        $this->authorize('view', $order);

        if (! $order->estaPagado()) {
            return redirect()->route('checkout.index')
                ->with('info', 'Este pedido todavía no tiene un pago confirmado.');
        }

        $order->load(['items.producto', 'payment']);

        return view('checkout.confirmacion', ['order' => $order]);
    }
}
