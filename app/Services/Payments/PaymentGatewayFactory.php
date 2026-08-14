<?php

namespace App\Services\Payments;

use App\Models\Payment;
use InvalidArgumentException;

/**
 * Traduce el método de pago elegido en el checkout ("tarjeta" |
 * "paypal") a la implementación de PaymentGatewayInterface que debe
 * procesarlo. Se resuelve vía el contenedor (app()->make()) en vez de
 * `new`, así los tests pueden enlazar un doble de prueba
 * (Tests\Support\FakePaymentGateway) sin tocar este archivo.
 */
class PaymentGatewayFactory
{
    public static function make(string $metodoPago): PaymentGatewayInterface
    {
        return match ($metodoPago) {
            Payment::METODO_TARJETA => app(StripePaymentService::class),
            Payment::METODO_PAYPAL => app(PayPalPaymentService::class),
            default => throw new InvalidArgumentException("Método de pago desconocido: {$metodoPago}"),
        };
    }
}
