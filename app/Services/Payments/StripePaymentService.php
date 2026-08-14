<?php

namespace App\Services\Payments;

use App\Exceptions\GatewayNoConfiguradoException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Stripe Checkout Session, pensado para TEST MODE mientras el proyecto
 * no tenga claves de producción (y nunca debería, para este proyecto
 * universitario).
 *
 * Se habla con la API REST de Stripe directamente (Http facade), sin
 * el SDK oficial `stripe/stripe-php`: Checkout Sessions es HTTP plano
 * autenticado con la clave secreta como Bearer token, así que no hace
 * falta agregar una dependencia de Composer nueva.
 *
 * El número de tarjeta NUNCA pasa por este servidor: el comprador lo
 * escribe en la página alojada por Stripe; a nosotros solo nos llega
 * una referencia de sesión.
 */
class StripePaymentService implements PaymentGatewayInterface
{
    private const API_BASE = 'https://api.stripe.com/v1';

    /**
     * Monedas que Stripe trata como "de 0 decimales" (el monto se
     * manda tal cual, no ×100). CRC no está en esta lista: se trata
     * como de 2 decimales, igual que USD/EUR.
     */
    private const MONEDAS_SIN_DECIMALES = [
        'BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW',
        'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF',
    ];

    public function proveedor(): string
    {
        return 'stripe';
    }

    public function iniciar(Order $order, Payment $payment, string $successUrl, string $cancelUrl): PaymentInitiationResult
    {
        $secretKey = config('services.stripe.secret');

        if (! $secretKey) {
            throw new GatewayNoConfiguradoException(
                'El pago con tarjeta (Stripe) todavía no está configurado: faltan STRIPE_KEY/STRIPE_SECRET '
                .'en el archivo .env. El checkout ya está listo, solo falta agregar credenciales de modo prueba.'
            );
        }

        $order->loadMissing('items.producto');

        $lineItems = $order->items->map(fn ($item) => [
            'price_data' => [
                'currency' => strtolower($order->moneda),
                'product_data' => ['name' => $item->producto->nombre],
                'unit_amount' => $this->aMontoMinimo((float) $item->precio_unitario, $order->moneda),
            ],
            'quantity' => $item->cantidad,
        ])->values()->all();

        // Impuesto + envío se agregan como una línea aparte: así el
        // total que ve el comprador en Stripe coincide exactamente con
        // el total calculado por CartService, sin duplicar esas reglas
        // dentro de Stripe (Stripe Tax no se usa a propósito).
        $extras = round((float) $order->impuesto + (float) $order->envio, 2);
        if ($extras > 0) {
            $lineItems[] = [
                'price_data' => [
                    'currency' => strtolower($order->moneda),
                    'product_data' => ['name' => 'Impuestos y envío'],
                    'unit_amount' => $this->aMontoMinimo($extras, $order->moneda),
                ],
                'quantity' => 1,
            ];
        }

        $respuesta = Http::asForm()
            ->withToken($secretKey)
            ->withHeaders(['Idempotency-Key' => 'nebula-order-'.$order->id.'-payment-'.$payment->id])
            ->post(self::API_BASE.'/checkout/sessions', [
                'mode' => 'payment',
                'success_url' => $successUrl.(str_contains($successUrl, '?') ? '&' : '?').'session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => $cancelUrl,
                'client_reference_id' => (string) $order->id,
                'customer_email' => $order->email_cliente,
                'line_items' => $lineItems,
                'metadata' => [
                    'order_id' => (string) $order->id,
                    'payment_id' => (string) $payment->id,
                ],
            ]);

        if ($respuesta->failed()) {
            Log::error('Stripe: fallo al crear Checkout Session', [
                'order_id' => $order->id,
                'status' => $respuesta->status(),
                'body' => $respuesta->json(),
            ]);

            throw new GatewayNoConfiguradoException(
                'Stripe rechazó la solicitud de pago. Revisa las credenciales de modo prueba en .env.'
            );
        }

        $datos = $respuesta->json();

        return new PaymentInitiationResult(
            referenciaProveedor: $datos['id'],
            urlRedireccion: $datos['url'],
        );
    }

    public function verificar(string $referenciaProveedor): PaymentVerificationResult
    {
        $secretKey = config('services.stripe.secret');

        if (! $secretKey) {
            throw new GatewayNoConfiguradoException('El pago con tarjeta (Stripe) no está configurado.');
        }

        $respuesta = Http::withToken($secretKey)->get(self::API_BASE.'/checkout/sessions/'.$referenciaProveedor);

        if ($respuesta->failed()) {
            return new PaymentVerificationResult(exitoso: false, estadoProveedor: 'error_api', referenciaProveedor: $referenciaProveedor);
        }

        $datos = $respuesta->json();
        $pagado = ($datos['payment_status'] ?? null) === 'paid' && ($datos['status'] ?? null) === 'complete';

        return new PaymentVerificationResult(
            exitoso: $pagado,
            estadoProveedor: $datos['payment_status'] ?? 'desconocido',
            referenciaProveedor: $datos['id'] ?? $referenciaProveedor,
        );
    }

    private function aMontoMinimo(float $monto, string $moneda): int
    {
        if (in_array(strtoupper($moneda), self::MONEDAS_SIN_DECIMALES, true)) {
            return (int) round($monto);
        }

        return (int) round($monto * 100);
    }
}
