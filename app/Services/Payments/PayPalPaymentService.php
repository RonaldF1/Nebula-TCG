<?php

namespace App\Services\Payments;

use App\Exceptions\GatewayNoConfiguradoException;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PayPal Orders API v2.
 *
 * Este proyecto utiliza PayPal Sandbox.
 *
 * Nebula TCG trabaja internamente con colones costarricenses (CRC),
 * pero PayPal Orders API no admite CRC. Por este motivo, únicamente
 * al enviar el pago a PayPal se convierte el total del pedido a USD.
 *
 * El pedido dentro de Nebula continúa almacenándose y mostrándose
 * normalmente en CRC.
 */
class PayPalPaymentService implements PaymentGatewayInterface
{
    /**
     * Nombre interno del proveedor.
     */
    public function proveedor(): string
    {
        return 'paypal';
    }

    /**
     * Devuelve la URL correspondiente al entorno configurado.
     */
    private function baseUrl(): string
    {
        return config('services.paypal.mode') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    /**
     * Comprueba que existan las credenciales de PayPal.
     */
    private function credencialesConfiguradas(): bool
    {
        return (bool) config('services.paypal.client_id')
            && (bool) config('services.paypal.client_secret');
    }

    /**
     * Obtiene un token OAuth de PayPal.
     */
    private function tokenAcceso(): string
    {
        if (! $this->credencialesConfiguradas()) {
            throw new GatewayNoConfiguradoException(
                'El pago con PayPal todavía no está configurado: '
                .'faltan PAYPAL_CLIENT_ID/PAYPAL_CLIENT_SECRET '
                .'en el archivo .env.'
            );
        }

        $respuesta = Http::asForm()
            ->withBasicAuth(
                config('services.paypal.client_id'),
                config('services.paypal.client_secret')
            )
            ->post(
                $this->baseUrl().'/v1/oauth2/token',
                [
                    'grant_type' => 'client_credentials',
                ]
            );

        if ($respuesta->failed()) {
            Log::error(
                'PayPal: no se pudo obtener token de acceso',
                [
                    'status' => $respuesta->status(),
                ]
            );

            throw new GatewayNoConfiguradoException(
                'PayPal rechazó las credenciales configuradas. '
                .'Revisa PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET en .env.'
            );
        }

        $token = $respuesta->json('access_token');

        if (! $token) {
            throw new GatewayNoConfiguradoException(
                'PayPal no devolvió un token de acceso válido.'
            );
        }

        return $token;
    }

    /**
     * Inicia una orden de pago en PayPal Sandbox.
     *
     * Nebula mantiene el pedido en CRC, pero para PayPal convertimos
     * únicamente el total del pedido a USD.
     */
    public function iniciar(
        Order $order,
        Payment $payment,
        string $successUrl,
        string $cancelUrl
    ): PaymentInitiationResult {
        $token = $this->tokenAcceso();

        /*
         * Configuración definida en config/services.php.
         *
         * PAYPAL_CURRENCY=USD
         * PAYPAL_CRC_PER_USD=500
         */
        $monedaPayPal = strtoupper(
            (string) config('services.paypal.currency', 'USD')
        );

        $crcPorUsd = (float) config(
            'services.paypal.crc_per_usd',
            500
        );

        if ($crcPorUsd <= 0) {
            throw new GatewayNoConfiguradoException(
                'El tipo de cambio configurado para PayPal no es válido.'
            );
        }

        /*
         * Ejemplo:
         *
         * ₡27.360 / 500 = $54.72 USD
         */
        $totalPayPal = number_format(
            (float) $order->total / $crcPorUsd,
            2,
            '.',
            ''
        );

        $respuesta = Http::withToken($token)
            ->withHeaders([
                'PayPal-Request-Id' =>
                    'nebula-order-'.$order->id.'-payment-'.$payment->id,
            ])
            ->post(
                $this->baseUrl().'/v2/checkout/orders',
                [
                    'intent' => 'CAPTURE',

                    'purchase_units' => [
                        [
                            'reference_id' => (string) $order->id,

                            'custom_id' => (string) $order->id,

                            'description' =>
                                'Pedido #'.$order->id.' - Nebula TCG',

                            'amount' => [
                                'currency_code' => $monedaPayPal,
                                'value' => $totalPayPal,
                            ],
                        ],
                    ],

                    'application_context' => [
                        'brand_name' => 'Nebula TCG',
                        'user_action' => 'PAY_NOW',
                        'return_url' => $successUrl,
                        'cancel_url' => $cancelUrl,
                    ],
                ]
            );

        if ($respuesta->failed()) {
            Log::error(
                'PayPal: fallo al crear la orden',
                [
                    'order_id' => $order->id,
                    'status' => $respuesta->status(),
                    'body' => $respuesta->json(),
                ]
            );

            throw new GatewayNoConfiguradoException(
                'PayPal no pudo procesar la solicitud de pago. '
                .'Revisa storage/logs/laravel.log para conocer el motivo.'
            );
        }

        $datos = $respuesta->json();

        $aprobar = collect(
            $datos['links'] ?? []
        )->firstWhere(
            'rel',
            'approve'
        );

        if (! $aprobar || empty($aprobar['href'])) {
            throw new GatewayNoConfiguradoException(
                'PayPal no devolvió una URL de aprobación para este pago.'
            );
        }

        return new PaymentInitiationResult(
            referenciaProveedor: $datos['id'],
            urlRedireccion: $aprobar['href'],
        );
    }

    /**
     * Verifica una orden de PayPal.
     *
     * Si la orden ya fue aprobada por el comprador, se realiza
     * la captura del pago desde el servidor.
     */
    public function verificar(
        string $referenciaProveedor
    ): PaymentVerificationResult {
        $token = $this->tokenAcceso();

        $consulta = Http::withToken($token)
            ->get(
                $this->baseUrl()
                .'/v2/checkout/orders/'
                .$referenciaProveedor
            );

        if ($consulta->failed()) {
            Log::error(
                'PayPal: fallo al consultar la orden',
                [
                    'id' => $referenciaProveedor,
                    'status' => $consulta->status(),
                    'body' => $consulta->json(),
                ]
            );

            return new PaymentVerificationResult(
                exitoso: false,
                estadoProveedor: 'error_api',
                referenciaProveedor: $referenciaProveedor
            );
        }

        $estado = $consulta->json('status');

        /*
         * El comprador ya aprobó el pago en PayPal.
         * Ahora se captura servidor a servidor.
         */
        if ($estado === 'APPROVED') {
            $captura = Http::withToken($token)
                ->withHeaders([
                    'PayPal-Request-Id' =>
                        'nebula-capture-'.$referenciaProveedor,
                ])
                ->post(
                    $this->baseUrl()
                    .'/v2/checkout/orders/'
                    .$referenciaProveedor
                    .'/capture',
                    (object) []
                );

            if ($captura->failed()) {
                Log::error(
                    'PayPal: fallo al capturar la orden',
                    [
                        'id' => $referenciaProveedor,
                        'status' => $captura->status(),
                        'body' => $captura->json(),
                    ]
                );

                return new PaymentVerificationResult(
                    exitoso: false,
                    estadoProveedor: 'error_captura',
                    referenciaProveedor: $referenciaProveedor
                );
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
     * Verifica la firma de webhooks de PayPal.
     *
     * PayPal exige consultar su API para validar la firma del evento.
     */
    public function firmaWebhookValida(
        Request $request
    ): bool {
        $webhookId = config(
            'services.paypal.webhook_id'
        );

        if (
            ! $webhookId
            || ! $this->credencialesConfiguradas()
        ) {
            return false;
        }

        $token = $this->tokenAcceso();

        $respuesta = Http::withToken($token)
            ->post(
                $this->baseUrl()
                .'/v1/notifications/verify-webhook-signature',
                [
                    'auth_algo' =>
                        $request->header('Paypal-Auth-Algo'),

                    'cert_url' =>
                        $request->header('Paypal-Cert-Url'),

                    'transmission_id' =>
                        $request->header('Paypal-Transmission-Id'),

                    'transmission_sig' =>
                        $request->header('Paypal-Transmission-Sig'),

                    'transmission_time' =>
                        $request->header('Paypal-Transmission-Time'),

                    'webhook_id' =>
                        $webhookId,

                    'webhook_event' =>
                        $request->json()->all(),
                ]
            );

        return $respuesta->ok()
            && $respuesta->json('verification_status') === 'SUCCESS';
    }
}