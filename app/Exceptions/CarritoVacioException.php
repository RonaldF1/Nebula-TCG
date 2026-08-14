<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Se lanza si se intenta iniciar un pago con el carrito vacío (por
 * ejemplo, alguien reenvía el formulario de checkout después de ya
 * haber vaciado su carrito en otra pestaña).
 */
class CarritoVacioException extends RuntimeException
{
    //
}
