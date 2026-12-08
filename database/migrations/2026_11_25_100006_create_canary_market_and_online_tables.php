<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('ip_bans', function (Blueprint $t) {
            $t->integer('ip')->primary();
            $t->string('reason', 255);
            $t->bigInteger('banned_at');
            $t->bigInteger('expires_at');
            $t->integer('banned_by')->index();
            $t->foreign('banned_by')->references('id')->on('players')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('market_history', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('player_id');
            $t->tinyInteger('sale')->default(0);
            $t->unsignedInteger('itemtype');
            $t->unsignedSmallInteger('amount');
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedBigInteger('expires_at');
            $t->unsignedBigInteger('inserted');
            $t->unsignedTinyInteger('state');
            $t->unsignedTinyInteger('tier')->default(0);
            $t->index(['player_id', 'sale']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('market_offers', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('player_id')->index();
            $t->tinyInteger('sale')->default(0);
            $t->unsignedInteger('itemtype');
            $t->unsignedSmallInteger('amount');
            $t->unsignedBigInteger('created')->index();
            $t->tinyInteger('anonymous')->default(0);
            $t->unsignedBigInteger('price')->default(0);
            $t->unsignedTinyInteger('tier')->default(0);
            $t->index(['sale', 'itemtype']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        // Tabela em memória que o servidor limpa/preenche ao ligar. O MySQL ignora FOREIGN KEY em ENGINE=MEMORY,
        // então ela é omitida aqui (e o site só lê esta tabela).
        $this->create('players_online', function (Blueprint $t) {
            $t->engine = 'MEMORY';
            $t->integer('player_id')->primary();
        });

        $this->create('active_livestream_casters', function (Blueprint $t) {
            $t->integer('caster_id')->primary();
            $t->unsignedTinyInteger('livestream_status')->default(0);
            $t->unsignedInteger('livestream_viewers')->default(0);
            $t->foreign('caster_id')->references('id')->on('players')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        $this->dropAll('active_livestream_casters', 'players_online', 'market_offers', 'market_history', 'ip_bans');
    }
};
