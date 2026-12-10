<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Opção de enquete com descrição curta e imagem (arquivo no disco local, servido por rota). */
    public function up(): void
    {
        Schema::table('poll_options', function (Blueprint $table) {
            $table->string('description', 300)->nullable()->after('text');
            $table->string('image_path')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('poll_options', function (Blueprint $table) {
            $table->dropColumn(['description', 'image_path']);
        });
    }
};
