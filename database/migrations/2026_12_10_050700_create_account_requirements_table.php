<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pendências na conta: algo que a equipe pede e o próprio jogador resolve pelo site (trocar o nome de um personagem,
 * confirmar uma advertência, ativar a 2FA), com prazo. Vencido o prazo, a consequência é aplicada uma vez (expired_at).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_requirements', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('account_id')->index();
            $t->string('type', 24);
            $t->unsignedInteger('player_id')->nullable();
            $t->string('player_name', 30)->nullable();
            $t->text('message');
            $t->timestamp('due_at');
            $t->string('status', 10)->default('pending')->index();
            $t->timestamp('expired_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->string('resolution', 255)->nullable();
            $t->unsignedBigInteger('source_ticket_id')->nullable();
            $t->unsignedInteger('created_by')->nullable();
            $t->unsignedInteger('cancelled_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_requirements');
    }
};
