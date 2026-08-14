<?php

namespace Tests\Support;

use App\Models\Order;
use App\Models\Payment;
use App\Services\Payments\PaymentGatewayInterface;
use App\Services\Payments\PaymentInitiationResult;
use App\Services\Payments\PaymentVerificationResult;

/**
 * Doble de prueba de PaymentGatewayInterface. SOLO se usa en tests (se
 * enlaza en el contenedor dentro de CheckoutTest, nunca en código de
 * producción) — no llama ninguna API real ni cobra dinero de verdad.
 * Simula localmente para poder probar todo el flujo de checkout
 * (iniciar pago, volver, confirmar) de forma determinista y offline.
 */
class FakePaymentGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly string $nombreProveedor = 'fake',
        private readonly bool $exitoso = true,
    ) {
    }

    public function proveedor(): string
    {
        return $this->nombreProveedor;
    }

    public function iniciar(Order $order, Payment $payment, string $successUrl, string $cancelUrl): PaymentInitiationResult
    {
        $referencia = 'fake_ref_'.$order->id.'_'.$payment->id;

        return new PaymentInitiationResult(
            referenciaProveedor: $referencia,
            urlRedireccion: $successUrl.(str_contains($successUrl, '?') ? '&' : '?').'session_id='.$referencia,
        );
    }

    public function verificar(string $referenciaProveedor): PaymentVerificationResult
    {
        return new PaymentVerificationResult(
            exitoso: $this->exitoso,
            estadoProveedor: $this->exitoso ? 'paid' : 'failed',
            referenciaProveedor: $referenciaProveedor,
        );
    }
}
