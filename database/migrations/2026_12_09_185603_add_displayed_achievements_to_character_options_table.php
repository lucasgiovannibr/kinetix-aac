<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Conquistas que o dono escolheu mostrar na página pública do personagem (até 5 nomes, como no tibia.com).
        Schema::table('character_options', function (Blueprint $table) {
            $table->json('displayed_achievements')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('character_options', function (Blueprint $table) {
            $table->dropColumn('displayed_achievements');
        });
    }
};
