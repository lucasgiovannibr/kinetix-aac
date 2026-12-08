<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Oculto e principal: o Canary não tem essas colunas; ficam no banco do site.
        Schema::create('character_options', function (Blueprint $table) {
            $table->unsignedInteger('player_id')->primary();
            $table->unsignedInteger('account_id')->index();
            $table->boolean('hidden')->default(false);
            $table->boolean('main')->default(false);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_options');
    }
};
