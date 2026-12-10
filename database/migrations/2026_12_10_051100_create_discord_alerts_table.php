<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Alertas já enviados ao Discord da equipe: evita repetir o mesmo aviso e guarda quando o problema foi resolvido. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('discord_alerts', function (Blueprint $t) {
            $t->id();
            $t->string('key', 150)->unique();
            $t->string('kind', 30)->index();
            $t->string('title');
            $t->dateTime('sent_at');
            $t->dateTime('resolved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('discord_alerts');
    }
};
