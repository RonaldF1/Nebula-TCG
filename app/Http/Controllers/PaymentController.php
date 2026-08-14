<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\CheckoutService;
use App\Services\Payments\PaymentGatewayFactory;
use App\Services\Payments\PayPalPaymentService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

/**
 * Retorno del comprador desde la pasarela (success/cancel) y webhooks
 * asíncronos de confirmación. Ningún método de aquí marca un pedido
 * como pagado sin antes verificarlo servidor-a-servidor contra
 * Stripe/PayPal — nunca a partir de un parámetro de la URL sin validar
 * (p. ej. ?success=true no existe en este sistema a propósito).
 */
class PaymentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly CheckoutService $checkout)
    {
    }

    /**
     * GET /checkout/exito — el comprador vuelve aquí desde Stripe/
     * PayPal tras intentar pagar en la página alojada del proveedor.
     */
    public function success(Request $request): RedirectResponse
    {
        $payment = $this->resolverPaymentDesdeRetorno($request);

        if (! $payment) {
            return redirect()->route('carrito.index')
                ->with('error', 'No se pudo identificar tu pago. Si el cobro sí se realizó, contáctanos con tu número de pedido.');
        }

        $this->authorize('view', $payment->order);

        $gateway = PaymentGatewayFactory::make($payment->metodo_pago);
        $verificacion = $gateway->verificar($payment->transaccion_id);

        $order = $this->checkout->confirmarPago($payment->order, $payment, $verificacion);

        if (! $order->estaPagado()) {
            return redirect()->route('checkout.index')
                ->with('error', 'No pudimos confirmar tu pago. Tu carrito sigue intacto: puedes intentarlo de nuevo.');
        }

        return redirect()->route('checkout.confirmacion', $order);
    }

    /**
     * GET /checkout/cancelado — el comprador canceló en la página de la
     * pasarela (o volvió atrás). NO se toca stock ni carrito.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $payment = $this->resolverPaymentDesdeRetorno($request);

        if ($payment) {
            $this->authorize('view', $payment->order);
            $this->checkout->cancelarPagoPendiente($payment);
        }

        return redirect()->route('checkout.index')
            ->with('info', 'Cancelaste el pago. Tu carrito sigue intacto, puedes intentarlo de nuevo cuando quieras.');
    }

    /**
     * POST /checkout/webhook/{proveedor} — confirmación asíncrona
     * servidor-a-servidor de Stripe/PayPal. Es la fuente de verdad más
     * confiable (no depende de que el navegador del comprador vuelva a
     * /checkout/exito), así que repite la misma confirmación de forma
     * idempotente. La firma del webhook SIEMPRE se valida antes de
     * procesar nada; eventos repetidos no reprocesan el pedido gracias
     * a la idempotencia de CheckoutService::confirmarPago().
     */
    public function webhook(Request $request, string $proveedor): Response
    {
        return match ($proveedor) {
            'stripe' => $this->webhookStripe($request),
            'paypal' => $this->webhookPaypal($request),
            default => response('Proveedor desconocido', 404),
        };
    }

    private function webhookStripe(Request $request): Response
    {
        $secret = config('services.stripe.webhook_secret');

        if (! $secret) {
            Log::warning('Webhook de Stripe recibido pero STRIPE_WEBHOOK_SECRET no está configurado; se ignora.');

            return response('Webhook no configurado', 501);
        }

        if (! $this->firmaStripeValida($request->getContent(), (string) $request->header('Stripe-Signature'), $secret)) {
            Log::warning('Webhook de Stripe con firma inválida.');

            return response('Firma inválida', 400);
        }

        $evento = $request->json()->all();

        if (($evento['type'] ?? null) !== 'checkout.session.completed') {
            return response('ok', 200);
        }

        $sessionId = $evento['data']['object']['id'] ?? null;
        $payment = $sessionId ? Payment::where('transaccion_id', $sessionId)->first() : null;

        if (! $payment) {
            return response('ok', 200);
        }

        $gateway = PaymentGatewayFactory::make($payment->metodo_pago);
        $verificacion = $gateway->verificar($payment->transaccion_id);
        $this->checkout->confirmarPago($payment->order, $payment, $verificacion);

        return response('ok', 200);
    }

    private function firmaStripeValida(string $payload, string $header, string $secret): bool
    {
        $partes = [];
        foreach (explode(',', $header) as $par) {
            [$clave, $valor] = array_pad(explode('=', $par, 2), 2, null);
            if ($clave !== null) {
                $partes[$clave] = $valor;
            }
        }

        $timestamp = $partes['t'] ?? null;
        $firmaEsperada = $partes['v1'] ?? null;

        if (! $timestamp || ! $firmaEsperada) {
            return false;
        }

        // Ventana de tolerancia (5 min) contra ataques de repetición.
        if (abs(time() - (int) $timestamp) > 300) {
            return false;
        }

        $calculada = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        return hash_equals($calculada, $firmaEsperada);
    }

    private function webhookPaypal(Request $request): Response
    {
        $webhookId = config('services.paypal.webhook_id');

        if (! $webhookId) {
            Log::warning('Webhook de PayPal recibido pero PAYPAL_WEBHOOK_ID no está configurado; se ignora.');

            return response('Webhook no configurado', 501);
        }

        /** @var PayPalPaymentService $gateway */
        $gateway = app(PayPalPaymentService::class);

        if (! $gateway->firmaWebhookValida($request)) {
            Log::warning('Webhook de PayPal con firma inválida.');

            return response('Firma inválida', 400);
        }

        $evento = $request->json()->all();
        $tipo = $evento['event_type'] ?? null;

        if (! in_array($tipo, ['CHECKOUT.ORDER.APPROVED', 'PAYMENT.CAPTURE.COMPLETED'], true)) {
            return response('ok', 200);
        }

        $ordenPaypalId = $evento['resource']['id']
            ?? ($evento['resource']['supplementary_data']['related_ids']['order_id'] ?? null);

        $payment = $ordenPaypalId ? Payment::where('transaccion_id', $ordenPaypalId)->first() : null;

        if (! $payment) {
            return response('ok', 200);
        }

        $verificacion = $gateway->verificar($payment->transaccion_id);
        $this->checkout->confirmarPago($payment->order, $payment, $verificacion);

        return response('ok', 200);
    }

    /**
     * Stripe manda ?session_id=...; PayPal manda ?token=... (el id de
     * la orden de PayPal). En ambos casos ese valor es exactamente lo
     * que guardamos en payments.transaccion_id al iniciar el pago.
     */
    private function resolverPaymentDesdeRetorno(Request $request): ?Payment
    {
        $referencia = $request->query('session_id') ?? $request->query('token');

        if (! $referencia) {
            return null;
        }

        return Payment::where('transaccion_id', $referencia)->first();
    }
}
