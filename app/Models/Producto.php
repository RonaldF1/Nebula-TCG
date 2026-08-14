<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'categoria_id',
        'nombre',
        'slug',
        'descripcion',
        'precio',
        'stock',
        'imagen',
        'set',
        'rareza',
        'anio',
        'idioma',
        'tipo_producto',
    ];

    /**
     * Usar el slug en vez del id en las rutas (/catalogo/{producto:slug}).
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class, 'producto_id');
    }

    public function vistas()
    {
        return $this->hasMany(Vista::class, 'producto_id');
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class, 'producto_id');
    }

    public function tieneStock(int $cantidad = 1): bool
    {
        return $this->stock >= $cantidad;
    }

    private const CARPETA_PRODUCTOS = 'images/productos';
    private const CARPETA_PRODUCTOS_DETALLE = 'images/productos-detalle';
    private const EXTENSIONES = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    /**
     * URL de la imagen a mostrar para este producto.
     *
     * Orden de prioridad:
     * 1. Columna `imagen` (subida personalizada en storage).
     * 2. Imagen exacta por {slug}.{ext} en la carpeta del Set (ej: images/productos/Base Set/charizard-base-set.jpg).
     * 3. Imagen exacta por {slug}.{ext} en productos-detalle/ (para accesorios).
     * 4. Placeholder genérico si no existe archivo.
     */
    public function getImagenUrlAttribute(): string
    {
        // 1. Imagen en storage
        if ($this->imagen && file_exists(public_path('storage/' . $this->imagen))) {
            return asset('storage/' . $this->imagen);
        }

        // 2. Imagen en la carpeta del Set (si pertenece a un set)
        if ($this->set) {
            $rutaSet = $this->buscarImagenEnSet();
            if ($rutaSet) {
                return $rutaSet;
            }
        }

        // 3. Imagen en la carpeta plana (ej. accesorios)
        $rutaDetalle = $this->buscarImagenEnDetalle();
        if ($rutaDetalle) {
            return $rutaDetalle;
        }

        // 4. Placeholder genérico
        return 'https://placehold.co/400x300/1e293b/f8fafc?text=' . urlencode($this->nombre);
    }

    /**
     * Busca el archivo por slug dentro de public/images/productos/{NombreDelSet}/
     */
    private function buscarImagenEnSet(): ?string
    {
        $dir = public_path(self::CARPETA_PRODUCTOS . '/' . $this->set);

        if (!is_dir($dir)) {
            return null;
        }

        foreach (self::EXTENSIONES as $ext) {
            $archivo = $dir . '/' . $this->slug . '.' . $ext;
            if (file_exists($archivo)) {
                return asset(self::CARPETA_PRODUCTOS . '/' . rawurlencode($this->set) . '/' . $this->slug . '.' . $ext);
            }
        }

        return null;
    }

    /**
     * Busca el archivo por slug dentro de public/images/productos-detalle/
     */
    private function buscarImagenEnDetalle(): ?string
    {
        $dir = public_path(self::CARPETA_PRODUCTOS_DETALLE);

        if (!is_dir($dir)) {
            return null;
        }

        foreach (self::EXTENSIONES as $ext) {
            $archivo = $dir . '/' . $this->slug . '.' . $ext;
            if (file_exists($archivo)) {
                return asset(self::CARPETA_PRODUCTOS_DETALLE . '/' . $this->slug . '.' . $ext);
            }
        }

        return null;
    }
}