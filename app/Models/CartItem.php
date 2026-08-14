<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $table = 'cart_items';

    protected $fillable = [
        'cart_id',
        'producto_id',
        'cantidad',
    ];

    protected $casts = [
        'cantidad' => 'integer',
    ];

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * Subtotal de esta línea. El precio SIEMPRE se lee en vivo desde el
     * producto (nunca se confía en nada que venga del cliente).
     */
    public function getSubtotalAttribute(): float
    {
        return round($this->cantidad * (float) $this->producto->precio, 2);
    }

    /**
     * Si la cantidad pedida en el carrito ya no cabe en el stock actual
     * del producto (p. ej. otro usuario compró existencias mientras
     * estaba en el carrito).
     */
    public function getExcedeStockAttribute(): bool
    {
        return $this->cantidad > $this->producto->stock;
    }
}
