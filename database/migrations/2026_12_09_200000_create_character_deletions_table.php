<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Exclusões agendadas pelo site. O personagem continua jogável até delete_at; depois `ot:delete-characters`
        // marca players.deletion (o Canary esconde na hora qualquer valor diferente de 0, por isso a espera fica aqui).
        Schema::create('character_deletions', function (Blueprint $table) {
            $table->id();
            $table->integer('player_id')->unique();
            $table->unsignedInteger('account_id')->index();
            $table->timestamp('delete_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_deletions');
    }
};
