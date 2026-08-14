<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $table = 'payments';

    protected $fillable = [
        'order_id',
        'metodo_pago',
        'estado',
        'transaccion_id',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
