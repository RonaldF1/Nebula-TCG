<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * La tabla `orders` (de Ronald) ya traía user_id/total/impuesto/envio/
 * estado/numero_seguimiento. El checkout necesita, además:
 *
 * - `subtotal`: el carrito ya lo calcula (CartService::resumen()); antes
 *   de esto orders no lo persistía por separado del total.
 * - snapshot de a quién y a dónde se entrega (nombre/correo/teléfono/
 *   dirección/provincia/cantón/código postal/notas): si el usuario
 *   cambia su perfil después, el pedido histórico debe conservar los
 *   datos de entrega tal como eran al momento de comprar.
 * - `moneda`: siempre "CRC" hoy, pero centralizado por si el proyecto
 *   agrega otra moneda más adelante.
 * - `idempotency_key`: evita crear dos Order si el usuario presiona
 *   "Pagar ahora" dos veces (ver CheckoutService).
 *
 * No se toca ninguna columna existente ni se elimina nada: es
 * puramente aditivo, para no romper lo que Ronald ya migró.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('subtotal', 10, 2)->default(0)->after('user_id');
            $table->string('moneda', 3)->default('CRC')->after('total');
            $table->string('idempotency_key', 64)->nullable()->unique()->after('numero_seguimiento');

            $table->string('nombre_cliente')->nullable()->after('idempotency_key');
            $table->string('email_cliente')->nullable()->after('nombre_cliente');
            $table->string('telefono')->nullable()->after('email_cliente');
            $table->string('direccion')->nullable()->after('telefono');
            $table->string('provincia')->nullable()->after('direccion');
            $table->string('canton')->nullable()->after('provincia');
            $table->string('codigo_postal')->nullable()->after('canton');
            $table->text('notas')->nullable()->after('codigo_postal');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'subtotal',
                'moneda',
                'idempotency_key',
                'nombre_cliente',
                'email_cliente',
                'telefono',
                'direccion',
                'provincia',
                'canton',
                'codigo_postal',
                'notas',
            ]);
        });
    }
};
