<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;

/**
 * Contrato que debe cumplir cualquier pasarela de pago (Stripe, PayPal,
 * o alguna que se agregue más adelante). CheckoutController/
 * CheckoutService SIEMPRE programan contra esta interfaz, nunca contra
 * una implementación concreta — así agregar una pasarela nueva no
 * obliga a tocar el resto del checkout.
 */
interface PaymentGatewayInterface
{
    /**
     * Identificador corto de la pasarela ("stripe" | "paypal"), para
     * guardarlo en payments.proveedor y para que el webhook sepa qué
     * firma validar.
     */
    public function proveedor(): string;

    /**
     * Inicia el cobro en la pasarela mediante checkout alojado /
     * tokenización: el número de tarjeta NUNCA se recibe en nuestro
     * servidor. Devuelve la URL externa a la que hay que redirigir al
     * comprador para que complete el pago ahí.
     *
     * @throws \App\Exceptions\GatewayNoConfiguradoException si faltan credenciales o la pasarela rechaza la solicitud.
     */
    public function iniciar(Order $order, Payment $payment, string $successUrl, string $cancelUrl): PaymentInitiationResult;

    /**
     * Verificación servidor-a-servidor (autenticada con nuestras
     * credenciales, nunca confiando en el query string de la URL de
     * retorno) del estado real de un pago en la pasarela, a partir de
     * la referencia que ella misma asignó al iniciarlo.
     */
    public function verificar(string $referenciaProveedor): PaymentVerificationResult;
}
