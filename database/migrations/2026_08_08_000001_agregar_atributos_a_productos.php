<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->string('set')->nullable()->after('categoria_id');
            $table->string('rareza')->nullable()->after('set'); // Común, Poco Común, Rara, Ultra Rara, Secreto
            $table->unsignedSmallInteger('anio')->nullable()->after('rareza');
            $table->string('idioma')->default('español')->after('anio'); // español, inglés, japonés
            $table->string('tipo_producto')->nullable()->after('idioma'); // sobre, caja, carta, accesorio
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['set', 'rareza', 'anio', 'idioma', 'tipo_producto']);
        });
    }
};
