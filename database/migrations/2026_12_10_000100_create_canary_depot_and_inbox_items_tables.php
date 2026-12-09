<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Itens do depot e da inbox (schema.sql do Canary). Ignorado se as tabelas já existirem. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        foreach (['player_depotitems', 'player_inboxitems'] as $table) {
            $this->create($table, function (Blueprint $t) {
                $t->integer('player_id');
                $t->integer('sid');
                $t->integer('pid')->default(0);
                $t->integer('itemtype')->default(0);
                $t->integer('count')->default(0);
                $t->binary('attributes');
                $t->unique(['player_id', 'sid']);
                $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        $this->dropAll('player_inboxitems', 'player_depotitems');
    }
};
