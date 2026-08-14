<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando falta configuración (o las credenciales fueron
 * rechazadas) para la pasarela de pago elegida — Stripe o PayPal en
 * modo de prueba. A propósito NUNCA se captura silenciosamente como un
 * pago exitoso: el checkout debe mostrar con claridad que la pasarela
 * no está lista, nunca fingir que un cobro ocurrió.
 */
class GatewayNoConfiguradoException extends RuntimeException
{
    //
}
