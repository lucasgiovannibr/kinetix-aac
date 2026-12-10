<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/**
 * Denúncias (Ctrl+R) e relatórios de bug feitos dentro do jogo. O servidor grava aqui (data/events/scripts/player.lua)
 * e o site transforma cada linha em ticket (ot:import-server-reports).
 */
return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('server_reports', function (Blueprint $t) {
            $t->increments('id');
            $t->string('kind', 8);
            $t->integer('player_id');
            $t->string('player_name', 255);
            $t->string('target_name', 255)->nullable();
            $t->unsignedTinyInteger('report_type')->nullable();
            $t->unsignedTinyInteger('reason')->nullable();
            $t->unsignedTinyInteger('bug_category')->nullable();
            $t->text('comment');
            $t->text('statement')->nullable();
            $t->string('position', 32)->nullable();
            $t->string('player_position', 32)->nullable();
            $t->unsignedBigInteger('created_at');
            $t->unsignedBigInteger('ticket_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        $this->dropAll('server_reports');
    }
};
