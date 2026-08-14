<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La tabla `payments` (de Ronald) ya traía order_id/metodo_pago/estado/
 * transaccion_id (este último se reutiliza como referencia del
 * proveedor — Stripe Checkout Session id / PayPal Order id — así no se
 * duplica una columna con el mismo propósito).
 *
 * Se agrega SOLO lo necesario para que Payment sea una fuente de verdad
 * completa del cobro, sin guardar nunca datos sensibles de tarjeta:
 * - `monto` y `moneda`: lo realmente cobrado (puede diferir del total
 *   de la orden si en el futuro se admite un pago parcial/reembolso).
 * - `proveedor`: qué pasarela procesó el pago ("stripe" | "paypal"),
 *   útil para auditoría y para que el webhook sepa qué firma validar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('proveedor')->nullable()->after('metodo_pago');
            $table->decimal('monto', 10, 2)->default(0)->after('estado');
            $table->string('moneda', 3)->default('CRC')->after('monto');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['proveedor', 'monto', 'moneda']);
        });
    }
};
