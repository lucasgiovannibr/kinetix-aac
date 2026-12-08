<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('players', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('name', 255)->unique();
            $t->integer('group_id')->default(1);
            $t->unsignedInteger('account_id')->default(0)->index();
            $t->integer('level')->default(1);
            $t->integer('vocation')->default(0)->index();
            $t->integer('health')->default(150);
            $t->integer('healthmax')->default(150);
            $t->bigInteger('experience')->default(0);
            $t->integer('lookbody')->default(0);
            $t->integer('lookfeet')->default(0);
            $t->integer('lookhead')->default(0);
            $t->integer('looklegs')->default(0);
            $t->integer('looktype')->default(136);
            $t->integer('lookaddons')->default(0);
            $t->integer('maglevel')->default(0);
            $t->integer('mana')->default(0);
            $t->integer('manamax')->default(0);
            $t->unsignedBigInteger('manaspent')->default(0);
            $t->unsignedInteger('soul')->default(0);
            $t->integer('town_id')->default(1);
            $t->integer('posx')->default(0);
            $t->integer('posy')->default(0);
            $t->integer('posz')->default(0);
            // MySQL não aceita DEFAULT em BLOB: quem insere jogadores precisa informar '' (como o schema.sql faz).
            $t->rawColumn('conditions', 'mediumblob');
            $t->integer('cap')->default(0);
            $t->integer('sex')->default(0);
            $t->integer('pronoun')->default(0);
            $t->unsignedBigInteger('lastlogin')->default(0);
            $t->unsignedInteger('lastip')->default(0);
            $t->tinyInteger('save')->default(1);
            $t->tinyInteger('skull')->default(0);
            $t->bigInteger('skulltime')->default(0);
            $t->unsignedTinyInteger('expert_pvp_mode')->default(0);
            $t->unsignedBigInteger('lastlogout')->default(0);
            $t->tinyInteger('blessings')->default(0);
            foreach (range(1, 8) as $i) {
                $t->tinyInteger("blessings{$i}")->default(0);
            }
            $t->integer('onlinetime')->default(0);
            $t->bigInteger('deletion')->default(0);
            $t->unsignedBigInteger('balance')->default(0);
            $t->unsignedSmallInteger('offlinetraining_time')->default(43200);
            $t->tinyInteger('offlinetraining_skill')->default(-1);
            $t->unsignedSmallInteger('stamina')->default(2520);

            foreach (['fist', 'club', 'sword', 'axe', 'dist', 'shielding', 'fishing'] as $skill) {
                $t->unsignedInteger("skill_{$skill}")->default(10);
                $t->unsignedBigInteger("skill_{$skill}_tries")->default(0);
            }
            foreach (['critical_hit_chance', 'critical_hit_damage', 'life_leech_chance', 'life_leech_amount', 'mana_leech_chance', 'mana_leech_amount'] as $skill) {
                $t->unsignedInteger("skill_{$skill}")->default(0);
                $t->unsignedBigInteger("skill_{$skill}_tries")->default(0);
            }
            foreach (['criticalhit_chance', 'criticalhit_damage', 'lifeleech_chance', 'lifeleech_amount', 'manaleech_chance', 'manaleech_amount'] as $skill) {
                $t->unsignedBigInteger("skill_{$skill}")->default(0);
            }

            $t->unsignedInteger('manashield')->default(0);
            $t->unsignedInteger('max_manashield')->default(0);
            $t->unsignedSmallInteger('xpboost_stamina')->nullable();
            $t->unsignedTinyInteger('xpboost_value')->nullable();
            $t->unsignedBigInteger('marriage_status')->default(0);
            $t->integer('marriage_spouse')->default(-1);
            $t->bigInteger('bonus_rerolls')->default(0);
            $t->bigInteger('prey_wildcard')->default(0);
            $t->bigInteger('task_points')->default(0);
            $t->tinyInteger('quickloot_fallback')->nullable()->default(0);
            $t->unsignedTinyInteger('lookmountbody')->default(0);
            $t->unsignedTinyInteger('lookmountfeet')->default(0);
            $t->unsignedTinyInteger('lookmounthead')->default(0);
            $t->unsignedTinyInteger('lookmountlegs')->default(0);
            $t->unsignedInteger('lookfamiliarstype')->default(0);
            $t->tinyInteger('isreward')->default(1);
            $t->tinyInteger('istutorial')->default(0);
            $t->bigInteger('forge_dusts')->default(0);
            $t->bigInteger('forge_dust_level')->default(100);
            $t->tinyInteger('randomize_mount')->default(0);
            $t->integer('boss_points')->default(0);
            $t->string('comment', 255)->default('');
            $t->rawColumn('animus_mastery', 'mediumblob')->nullable();

            $t->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        $this->dropAll('players');
    }
};
