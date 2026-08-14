<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Se llama "Vista" (no "View") a propósito, para no chocar con la clase
 * Illuminate\View\View que usa Laravel internamente. La tabla real sigue
 * llamándose 'views' como pide el plan del proyecto.
 */
class Vista extends Model
{
    protected $table = 'views';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'producto_id',
        'viewed_at',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }
}
