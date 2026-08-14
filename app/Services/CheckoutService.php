<?php

namespace App\Services;

use App\Exceptions\CarritoVacioException;
use App\Exceptions\PedidoEnProcesoException;
use App\Exceptions\StockInsuficienteException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Producto;
use App\Models\User;
use App\Services\Payments\PaymentGatewayFactory;
use App\Services\Payments\PaymentVerificationResult;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Orquesta todo el proceso de checkout/pago: revalidar carrito y stock,
 * crear Order + OrderItems + Payment ("pendiente"), iniciar el cobro
 * con la pasarela elegida, y confirmar (o rechazar) el pago cuando la
 * pasarela responde.
 *
 * Reglas de oro de este archivo:
 * - Los precios SIEMPRE se vuelven a leer de `productos` aquí mismo,
 *   nunca del carrito ni de nada que venga del navegador.
 * - El stock se descuenta y el carrito se vacía SOLO después de una
 *   confirmación real y verificada de la pasarela — nunca antes.
 * - Toda escritura crítica va dentro de una transacción de BD.
 */
class CheckoutService
{
    /**
     * Ventana de tiempo (segundos) durante la cual un Order pendiente con
     * la misma idempotency_key se considera "todavía en curso" (posible
     * doble clic genuino sobre el mismo envío del formulario) y bloquea
     * un reintento. Pasada esta ventana sin que el pago se haya
     * confirmado, se considera un intento abandonado (p. ej. la pasarela
     * no estaba configurada, o el comprador cerró la pestaña) y se
     * cancela automáticamente — nunca debe bloquear al comprador para
     * siempre.
     */
    private const VENTANA_REUTILIZACION_SEGUNDOS = 15;

    public function __construct(private readonly CartService $carritos)
    {
    }

    /**
     * Vuelve a comprobar, con el stock EN VIVO (no el que había cuando
     * se agregó al carrito), si cada línea del carrito sigue teniendo
     * suficiente. Devuelve la lista de problemas; vacío = todo bien.
     *
     * @return array<int, array{producto: Producto, solicitado: int, disponible: int}>
     */
    public function validarStock(Cart $cart): array
    {
        $cart->loadMissing('items.producto');

        $problemas = [];

        foreach ($cart->items as $item) {
            $producto = Producto::find($item->producto_id);

            if (! $producto || $producto->stock < $item->cantidad) {
                $problemas[] = [
                    'producto' => $producto ?? $item->producto,
                    'solicitado' => $item->cantidad,
                    'disponible' => $producto->stock ?? 0,
                ];
            }
        }

        return $problemas;
    }

    /**
     * Resuelve qué hacer con un Order previo que tenga la MISMA
     * idempotency_key que el intento actual, antes de crear uno nuevo:
     *
     * - Si ese Order ya está pagado de verdad -> es un duplicado real
     *   (p. ej. el webhook y el regreso del navegador llegaron casi al
     *   mismo tiempo): se bloquea, nunca se cobra dos veces.
     * - Si se creó hace muy poco (dentro de VENTANA_REUTILIZACION_SEGUNDOS)
     *   -> lo más probable es un doble clic genuino sobre el MISMO envío
     *   del formulario: se bloquea brevemente para no duplicar el pedido.
     * - En cualquier otro caso -> es un intento abandonado (la pasarela
     *   no estaba configurada, el comprador cerró la pestaña, el
     *   navegador reenvió un formulario viejo con el botón "atrás",
     *   etc.). Nunca debe bloquear para siempre: se cancela ese intento
     *   viejo y se libera su idempotency_key para poder continuar con
     *   uno nuevo, sin tocar carrito ni stock (ese Order nunca llegó a
     *   pagarse).
     */
    private function liberarIntentoAnteriorSiCorresponde(string $idempotencyKey): void
    {
        $anterior = Order::where('idempotency_key', $idempotencyKey)->first();

        if (! $anterior) {
            return;
        }

        $anterior->loadMissing('payment');

        if ($anterior->estaPagado() || $anterior->payment?->estado === Payment::ESTADO_EXITOSO) {
            throw new PedidoEnProcesoException(
                'Este pedido ya fue confirmado. Revisa tu correo o el historial de pedidos antes de intentar de nuevo.'
            );
        }

        if ($anterior->created_at && $anterior->created_at->gt(now()->subSeconds(self::VENTANA_REUTILIZACION_SEGUNDOS))) {
            throw new PedidoEnProcesoException(
                'Ya estamos procesando tu pedido. Espera unos segundos y revisa si el pago se completó antes de intentar de nuevo.'
            );
        }

        if ($anterior->payment) {
            $anterior->payment->update(['estado' => Payment::ESTADO_CANCELADO]);
        }

        $anterior->update([
            'estado' => Order::ESTADO_CANCELADO,
            'idempotency_key' => null,
        ]);
    }

    /**
     * Crea el pedido (Order + OrderItems + Payment, todos "pendiente")
     * y le pide a la pasarela elegida que inicie el cobro. Devuelve la
     * URL externa a la que hay que redirigir al comprador.
     *
     * Todo ocurre dentro de UNA transacción: si la pasarela rechaza la
     * solicitud (p. ej. credenciales sandbox faltantes), se revierte
     * también la creación del pedido — nunca queda un Order huérfano.
     *
     * Idempotente: si ya existe un Order con esta idempotency_key (el
     * comprador presionó "Pagar ahora" más de una vez), no se crea un
     * segundo pedido.
     *
     * @return array{order: Order, payment: Payment, url_redireccion: string}
     */
    public function iniciarPago(
        User $user,
        Cart $cart,
        array $datosEntrega,
        string $metodoPago,
        string $idempotencyKey,
        string $successUrl,
        string $cancelUrl,
    ): array {
        $cart->loadMissing('items.producto');

        if ($cart->items->isEmpty()) {
            throw new CarritoVacioException('Tu carrito está vacío.');
        }

        // Stock con datos frescos — nunca el que había cuando se agregó al carrito.
        $problemas = $this->validarStock($cart);
        if (! empty($problemas)) {
            throw StockInsuficienteException::porProductos($problemas);
        }

        // Totales recalculados del lado del servidor (CartService es la
        // única fuente de verdad; el checkout nunca reimplementa esta
        // fórmula ni confía en nada que venga del navegador).
        $resumen = $this->carritos->resumen($cart);

        return DB::transaction(function () use ($user, $cart, $datosEntrega, $metodoPago, $idempotencyKey, $resumen, $successUrl, $cancelUrl) {
            // Decide qué hacer con cualquier Order que ya exista con esta
            // misma idempotency_key ANTES de intentar crear uno nuevo:
            // bloquea si es un duplicado real o un doble clic genuino muy
            // reciente; cancela y libera la clave si es un intento viejo
            // y abandonado (nunca deja al comprador bloqueado para siempre).
            $this->liberarIntentoAnteriorSiCorresponde($idempotencyKey);

            try {
                $order = Order::create(array_merge($datosEntrega, [
                    'user_id' => $user->id,
                    'subtotal' => $resumen['subtotal'],
                    'impuesto' => $resumen['impuesto'],
                    'envio' => $resumen['envio'],
                    'total' => $resumen['total'],
                    'moneda' => 'CRC',
                    'estado' => Order::ESTADO_PENDIENTE,
                    'idempotency_key' => $idempotencyKey,
                ]));
            } catch (QueryException $e) {
                // Red de seguridad además del chequeo de arriba: si dos
                // solicitudes con la misma idempotency_key llegaran a
                // pisarse de verdad en paralelo, la restricción UNIQUE
                // de la columna las separa igual — nunca dos Order para
                // el mismo intento de pago.
                throw new PedidoEnProcesoException(
                    'Ya estamos procesando tu pedido anterior. Espera un momento; si el problema persiste, revisa tu carrito.'
                );
            }

            foreach ($cart->items as $item) {
                $order->items()->create([
                    'producto_id' => $item->producto_id,
                    'cantidad' => $item->cantidad,
                    // Snapshot AHORA, con el precio fresco de la BD: si el
                    // precio del producto cambia después, este pedido
                    // conserva lo que realmente se cobró.
                    'precio_unitario' => $item->producto->precio,
                ]);
            }

            $payment = $order->payment()->create([
                'metodo_pago' => $metodoPago,
                'estado' => Payment::ESTADO_PENDIENTE,
                'monto' => $resumen['total'],
                'moneda' => 'CRC',
            ]);

            // Si la pasarela lanza GatewayNoConfiguradoException aquí,
            // la transacción completa se revierte: no queda Order ni
            // Payment "fantasma" por un intento que nunca llegó a la
            // pasarela.
            $gateway = PaymentGatewayFactory::make($metodoPago);
            $inicio = $gateway->iniciar($order, $payment, $successUrl, $cancelUrl);

            $payment->update([
                'proveedor' => $gateway->proveedor(),
                'transaccion_id' => $inicio->referenciaProveedor,
            ]);

            return [
                'order' => $order,
                'payment' => $payment,
                'url_redireccion' => $inicio->urlRedireccion,
            ];
        });
    }

    /**
     * Confirma (o rechaza) un pago a partir de una verificación YA
     * hecha servidor-a-servidor contra la pasarela (nunca a partir de
     * un parámetro de URL sin validar). Es el único lugar del sistema
     * que descuenta stock y vacía el carrito — y solo lo hace tras un
     * éxito verificado.
     *
     * Idempotente: si el pago ya estaba marcado como exitoso (porque el
     * webhook y el regreso del navegador llegaron ambos), no se procesa
     * dos veces ni se descuenta stock dos veces.
     */
    public function confirmarPago(Order $order, Payment $payment, PaymentVerificationResult $verificacion): Order
    {
        return DB::transaction(function () use ($order, $payment, $verificacion) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first() ?? $payment;

            if ($payment->estado === Payment::ESTADO_EXITOSO) {
                return $order->fresh(['items.producto', 'payment']);
            }

            if (! $verificacion->exitoso) {
                $payment->update(['estado' => Payment::ESTADO_FALLIDO]);
                $order->update(['estado' => Order::ESTADO_PAGO_FALLIDO]);

                return $order->fresh(['items.producto', 'payment']);
            }

            $payment->update([
                'estado' => Payment::ESTADO_EXITOSO,
                'transaccion_id' => $verificacion->referenciaProveedor ?? $payment->transaccion_id,
            ]);

            $order->loadMissing('items');
            foreach ($order->items as $item) {
                // Decremento condicional: nunca deja el stock en
                // negativo. Si por una carrera muy poco probable (el
                // comprador tardó en pagar y alguien más agotó el
                // producto mientras tanto) ya no alcanza, el pedido
                // pagado queda igual registrado para revisión manual —
                // el dinero ya lo confirmó la pasarela, así que no
                // tiene sentido "fallar" el pedido en este punto.
                Producto::where('id', $item->producto_id)
                    ->where('stock', '>=', $item->cantidad)
                    ->decrement('stock', $item->cantidad);
            }

            $order->update([
                'estado' => Order::ESTADO_PAGADO,
                'numero_seguimiento' => $order->numero_seguimiento ?? $this->generarNumeroSeguimiento(),
            ]);

            // El carrito se vacía SOLO ahora, con el pago ya confirmado.
            $cart = Cart::where('user_id', $order->user_id)->first();
            if ($cart) {
                $this->carritos->vaciar($cart);
            }

            return $order->fresh(['items.producto', 'payment']);
        });
    }

    /**
     * El comprador canceló en la página de la pasarela (o el pago
     * falló antes de llegar ahí). NO se toca stock ni carrito. Si el
     * pago ya estaba marcado exitoso (p. ej. el webhook llegó primero),
     * no se sobrescribe.
     */
    public function cancelarPagoPendiente(Payment $payment): void
    {
        if ($payment->estado === Payment::ESTADO_EXITOSO) {
            return;
        }

        DB::transaction(function () use ($payment) {
            $payment->update(['estado' => Payment::ESTADO_CANCELADO]);
            $payment->order->update(['estado' => Order::ESTADO_CANCELADO]);
        });
    }

    /**
     * Número de seguimiento único y legible, p. ej. "NEB-2026-A1B2C3".
     */
    private function generarNumeroSeguimiento(): string
    {
        do {
            $codigo = 'NEB-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        } while (Order::where('numero_seguimiento', $codigo)->exists());

        return $codigo;
    }
}
