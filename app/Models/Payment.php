<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $table = 'payments';

    /** Métodos de pago que el checkout ofrece. */
    public const METODO_TARJETA = 'tarjeta';

    public const METODO_PAYPAL = 'paypal';

    /** Estados posibles de un intento/registro de pago. */
    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_EXITOSO = 'exitoso';

    public const ESTADO_FALLIDO = 'fallido';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADO_REEMBOLSADO = 'reembolsado';

    protected $fillable = [
        'order_id',
        'metodo_pago',
        'proveedor',
        'estado',
        'transaccion_id',
        'monto',
        'moneda',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
