<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Candidaturas a guildas feitas pelo site (o Canary só tem convites: guild_invites).
        Schema::create('guild_applications', function (Blueprint $table) {
            $table->id();
            $table->integer('guild_id')->index();
            $table->integer('player_id')->index();
            $table->unsignedInteger('account_id');
            $table->string('message', 255)->nullable();
            // pending | accepted | rejected | withdrawn
            $table->string('status', 12)->default('pending')->index();
            $table->string('decided_by', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guild_applications');
    }
};
