<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Campos de cada categoria (details: tipo de violação, data do ocorrido, local, passos) e o pedido da loja
     * citado num ticket de Doações.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->json('details')->nullable()->after('reported_name');
            $table->unsignedBigInteger('shop_order_id')->nullable()->index()->after('details');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['shop_order_id']);
            $table->dropColumn(['details', 'shop_order_id']);
        });
    }
};
