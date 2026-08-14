<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $table = 'orders';

    /**
     * Estados posibles de un pedido. Centralizados aquí para no repetir
     * strings sueltos en controladores/servicios/vistas.
     */
    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_PAGADO = 'pagado';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADO_PAGO_FALLIDO = 'pago_fallido';

    protected $fillable = [
        'user_id',
        'subtotal',
        'total',
        'impuesto',
        'envio',
        'moneda',
        'estado',
        'numero_seguimiento',
        'idempotency_key',
        'nombre_cliente',
        'email_cliente',
        'telefono',
        'direccion',
        'provincia',
        'canton',
        'codigo_postal',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
            'impuesto' => 'decimal:2',
            'envio' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function estaPagado(): bool
    {
        return in_array($this->estado, [self::ESTADO_PAGADO, self::ESTADO_PROCESANDO, self::ESTADO_COMPLETADO], true);
    }
}
