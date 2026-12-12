<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** O que o próprio jogador fez no acesso da conta (logins, senha, e-mail, 2FA...), para o Histórico no painel. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_events', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('account_id');
            $t->string('type', 40);
            $t->string('detail', 600)->nullable();
            $t->string('ip', 45)->nullable()->index();
            $t->char('country', 2)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamp('created_at')->nullable()->index();
            $t->index(['account_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_events');
    }
};
