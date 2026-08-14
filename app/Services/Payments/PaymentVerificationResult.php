<?php

namespace App\Services\Payments;

/**
 * Resultado de preguntarle a la pasarela (servidor-a-servidor) si un
 * pago realmente se completó. Es lo único en lo que CheckoutService
 * confía para marcar un pedido como pagado — nunca un parámetro de la
 * URL de retorno del navegador.
 */
final class PaymentVerificationResult
{
    public function __construct(
        public readonly bool $exitoso,
        public readonly string $estadoProveedor,
        public readonly ?string $referenciaProveedor = null,
    ) {
    }
}
