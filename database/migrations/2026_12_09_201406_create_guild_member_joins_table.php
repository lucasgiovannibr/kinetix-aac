<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data de entrada na guilda (o Canary não guarda). Um registro por personagem: a última guilda em que entrou.
        Schema::create('guild_member_joins', function (Blueprint $table) {
            $table->id();
            $table->integer('player_id')->unique();
            $table->integer('guild_id')->index();
            $table->timestamp('joined_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guild_member_joins');
    }
};
