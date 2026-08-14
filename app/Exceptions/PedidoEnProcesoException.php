<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza cuando ya existe un Order para la misma idempotency_key —
 * es decir, el usuario presionó "Pagar ahora" más de una vez (doble
 * clic, doble envío del formulario, botón atrás + reenvío). Protege
 * contra crear dos pedidos por la misma compra.
 */
class PedidoEnProcesoException extends RuntimeException
{
    //
}
