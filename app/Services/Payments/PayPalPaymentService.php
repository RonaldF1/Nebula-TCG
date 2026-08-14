<?php

namespace App\Services\Payments;

use App\Exceptions\GatewayNoConfiguradoException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * PayPal Orders API v2, pensado para SANDBOX mientras el proyecto no
 * tenga credenciales "live" (y nunca debería, para este proyecto
 * universitario).
 *
 * Igual que Stripe, se habla HTTP directo (sin el SDK de PayPal) para
 * no agregar una dependencia de Composer nueva. El comprador aprueba
 * el pago e ingresa sus datos en la página alojada por PayPal; este
 * servidor nunca ve credenciales de su cuenta ni datos de tarjeta.
 */
class PayPalPaymentService implements PaymentGatewayInterface
{
    public function proveedor(): string
    {
        return 'paypal';
    }

    private function baseUrl(): string
    {
        return config('services.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    private function credencialesConfiguradas(): bool
    {
        return (bool) config('services.paypal.client_id') && (bool) config('services.paypal.client_secret');
    }

    private function tokenAcceso(): string
    {
        if (! $this->credencialesConfiguradas()) {
            throw new GatewayNoConfiguradoException(
                'El pago con PayPal todavía no está configurado: faltan PAYPAL_CLIENT_ID/PAYPAL_CLIENT_SECRET '
                .'en el archivo .env (modo sandbox). El checkout ya está listo, solo falta agregar credenciales.'
            );
        }

        $respuesta = Http::asForm()
            ->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.client_secret'))
            ->post($this->baseUrl().'/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if ($respuesta->failed()) {
            Log::error('PayPal: no se pudo obtener token de acceso', ['status' => $respuesta->status()]);

            throw new GatewayNoConfiguradoException('PayPal rechazó las credenciales configuradas. Revísalas en .env.');
        }

        return $respuesta->json('access_token');
    }

    public function iniciar(Order $order, Payment $payment, string $successUrl, string $cancelUrl): PaymentInitiationResult
    {
        $token = $this->tokenAcceso();

        $order->loadMissing('items.producto');

        $items = $order->items->map(fn ($item) => [
            'name' => Str::limit($item->producto->nombre, 120, ''),
            'quantity' => (string) $item->cantidad,
            'unit_amount' => [
                'currency_code' => $order->moneda,
                'value' => number_format((float) $item->precio_unitario, 2, '.', ''),
            ],
        ])->values()->all();

        $itemTotal = number_format((float) $order->subtotal, 2, '.', '');
        $taxTotal = number_format((float) $order->impuesto, 2, '.', '');
        $shipping = number_format((float) $order->envio, 2, '.', '');

        $respuesta = Http::withToken($token)
            ->withHeaders(['PayPal-Request-Id' => 'nebula-order-'.$order->id.'-payment-'.$payment->id])
            ->post($this->baseUrl().'/v2/checkout/orders', [
                'intent' => 'CAPTURE',
                'purchase_units' => [[
                    'reference_id' => (string) $order->id,
                    'custom_id' => (string) $order->id,
                    'amount' => [
                        'currency_code' => $order->moneda,
                        'value' => number_format((float) $order->total, 2, '.', ''),
                        'breakdown' => [
                            'item_total' => ['currency_code' => $order->moneda, 'value' => $itemTotal],
                            'tax_total' => ['currency_code' => $order->moneda, 'value' => $taxTotal],
                            'shipping' => ['currency_code' => $order->moneda, 'value' => $shipping],
                        ],
                    ],
                    'items' => $items,
                ]],
                'application_context' => [
                    'brand_name' => 'Nebula TCG',
                    'user_action' => 'PAY_NOW',
                    'return_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                ],
            ]);

        if ($respuesta->failed()) {
            Log::error('PayPal: fallo al crear la orden', [
                'order_id' => $order->id,
                'status' => $respuesta->status(),
                'body' => $respuesta->json(),
            ]);

            throw new GatewayNoConfiguradoException('PayPal rechazó la solicitud de pago. Revisa las credenciales sandbox en .env.');
        }

        $datos = $respuesta->json();
        $aprobar = collect($datos['links'] ?? [])->firstWhere('rel', 'approve');

        if (! $aprobar) {
            throw new GatewayNoConfiguradoException('PayPal no devolvió una URL de aprobación para este pago.');
        }

        return new PaymentInitiationResult(
            referenciaProveedor: $datos['id'],
            urlRedireccion: $aprobar['href'],
        );
    }

    public function verificar(string $referenciaProveedor): PaymentVerificationResult
    {
        $token = $this->tokenAcceso();

        $consulta = Http::withToken($token)->get($this->baseUrl().'/v2/checkout/orders/'.$referenciaProveedor);

        if ($consulta->failed()) {
            return new PaymentVerificationResult(exitoso: false, estadoProveedor: 'error_api', referenciaProveedor: $referenciaProveedor);
        }

        $estado = $consulta->json('status');

        // El comprador ya aprobó en la página de PayPal pero el dinero
        // todavía no se capturó: se captura aquí mismo, servidor-a-
        // servidor, nunca confiando solo en que el navegador volvió a
        // /checkout/exito.
        if ($estado === 'APPROVED') {
            $captura = Http::withToken($token)
                ->withHeaders(['PayPal-Request-Id' => 'nebula-capture-'.$referenciaProveedor])
                ->post($this->baseUrl().'/v2/checkout/orders/'.$referenciaProveedor.'/capture', (object) []);

            if ($captura->failed()) {
                Log::error('PayPal: fallo al capturar la orden', ['id' => $referenciaProveedor, 'status' => $captura->status()]);

                return new PaymentVerificationResult(exitoso: false, estadoProveedor: 'error_captura', referenciaProveedor: $referenciaProveedor);
            }

            $estado = $captura->json('status');
        }

        return new PaymentVerificationResult(
            exitoso: $estado === 'COMPLETED',
            estadoProveedor: $estado ?? 'desconocido',
            referenciaProveedor: $referenciaProveedor,
        );
    }

    /**
     * Verificación de firma de webhooks de PayPal: a diferencia de
     * Stripe (HMAC calculado localmente), PayPal exige devolverle el
     * evento completo a su propia API para que confirme que la firma
     * es válida (no hay forma de validarla sin llamarla).
     */
    public function firmaWebhookValida(Request $request): bool
    {
        $webhookId = config('services.paypal.webhook_id');

        if (! $webhookId || ! $this->credencialesConfiguradas()) {
            return false;
        }

        $token = $this->tokenAcceso();

        $respuesta = Http::withToken($token)->post($this->baseUrl().'/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $request->header('Paypal-Auth-Algo'),
            'cert_url' => $request->header('Paypal-Cert-Url'),
            'transmission_id' => $request->header('Paypal-Transmission-Id'),
            'transmission_sig' => $request->header('Paypal-Transmission-Sig'),
            'transmission_time' => $request->header('Paypal-Transmission-Time'),
            'webhook_id' => $webhookId,
            'webhook_event' => $request->json()->all(),
        ]);

        return $respuesta->ok() && $respuesta->json('verification_status') === 'SUCCESS';
    }
}
