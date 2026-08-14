<?php

namespace App\Services\Payments;

/**
 * Resultado de iniciar un cobro con una pasarela: a dónde redirigir al
 * comprador y con qué referencia identificó la pasarela ese intento.
 */
final class PaymentInitiationResult
{
    public function __construct(
        public readonly string $referenciaProveedor,
        public readonly string $urlRedireccion,
    ) {
    }
}
