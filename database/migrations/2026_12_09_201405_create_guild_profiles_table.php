<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Perfil da guilda guardado pelo site (o Canary só tem nome e MOTD em `guilds`).
        Schema::create('guild_profiles', function (Blueprint $table) {
            $table->id();
            $table->integer('guild_id')->unique();
            $table->text('description')->nullable();
            // Arquivo no disco local: guild-logos/{guild_id}.png
            $table->string('logo_path')->nullable();
            $table->boolean('applications_open')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guild_profiles');
    }
};
