<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * batch: códigos criados juntos no painel (para filtrar e exportar o lote). created_by: conta da equipe que criou.
     */
    public function up(): void
    {
        Schema::table('game_codes', function (Blueprint $table) {
            $table->string('batch', 26)->nullable()->index()->after('note');
            $table->unsignedInteger('created_by')->nullable()->after('batch');
        });
    }

    public function down(): void
    {
        Schema::table('game_codes', function (Blueprint $table) {
            $table->dropIndex(['batch']);
            $table->dropColumn(['batch', 'created_by']);
        });
    }
};
