<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un carrito por usuario autenticado, O un carrito de invitado
     * identificado por un token de sesión (`guest_token`). Nunca ambos
     * a la vez: un carrito de usuario tiene `guest_token` null, y un
     * carrito de invitado tiene `user_id` null (se fusiona y se borra
     * en cuanto ese invitado inicia sesión; ver CartService).
     */
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->onDelete('cascade');
            $table->string('guest_token', 36)->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
