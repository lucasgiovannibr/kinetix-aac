<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Conta congelada (em análise): a equipe trava a conta enquanto investiga, sem punir. "full" barra o login no jogo
 * e as ações de valor no site; "economy" só barra as ações de valor. O jogador conversa com a equipe pelo ticket ligado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_freezes', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('account_id')->index();
            $t->string('level', 10);
            $t->string('reason', 255);
            $t->text('player_message');
            $t->date('review_at');
            $t->unsignedBigInteger('ticket_id')->nullable();
            $t->unsignedInteger('frozen_by')->nullable();
            $t->timestamp('lifted_at')->nullable()->index();
            $t->unsignedInteger('lifted_by')->nullable();
            $t->string('lift_reason', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_freezes');
    }
};
