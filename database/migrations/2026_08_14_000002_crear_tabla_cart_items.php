<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Líneas del carrito. No se guarda precio_unitario aquí a propósito:
     * el precio de un artículo EN EL CARRITO (todavía no comprado) siempre
     * se lee en vivo desde `productos.precio` para que nunca quede
     * desactualizado. El snapshot de precio para el histórico de compras
     * vive en `order_items.precio_unitario`, no aquí.
     */
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cart_id')->constrained('carts')->onDelete('cascade');
            $table->foreignId('producto_id')->constrained('productos')->onDelete('cascade');
            $table->unsignedInteger('cantidad')->default(1);
            $table->timestamps();

            $table->unique(['cart_id', 'producto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};
