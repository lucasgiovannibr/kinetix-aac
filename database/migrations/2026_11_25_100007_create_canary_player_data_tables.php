<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Tudo que pertence a um personagem (itens, storage, prey, mortes, etc.). */
return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('player_charms', function (Blueprint $t) {
            $t->integer('player_id');
            $t->smallInteger('charm_points')->default(0);
            $t->smallInteger('minor_charm_echoes')->default(0);
            $t->smallInteger('max_charm_points')->default(0);
            $t->smallInteger('max_minor_charm_echoes')->default(0);
            $t->boolean('charm_expansion')->default(false);
            $t->integer('UsedRunesBit')->default(0);
            $t->integer('UnlockedRunesBit')->default(0);
            $t->binary('charms')->nullable();
            $t->binary('tracker list')->nullable();
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_deaths', function (Blueprint $t) {
            $t->integer('player_id')->index();
            $t->unsignedBigInteger('time')->default(0);
            $t->integer('level')->default(1);
            $t->string('killed_by', 255)->index();
            $t->tinyInteger('is_player')->default(1);
            $t->string('mostdamage_by', 100)->index();
            $t->tinyInteger('mostdamage_is_player')->default(0);
            $t->tinyInteger('unjustified')->default(0);
            $t->tinyInteger('mostdamage_unjustified')->default(0);
            $t->text('participants');
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        // depotitems / inboxitems / rewards têm o mesmo formato: sid é único por jogador.
        foreach (['player_depotitems', 'player_inboxitems', 'player_rewards'] as $table) {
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

        $this->create('player_hirelings', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('player_id');
            $t->string('name', 255)->nullable();
            $t->unsignedTinyInteger('active')->default(0);
            $t->unsignedTinyInteger('sex')->default(0);
            $t->integer('posx')->default(0);
            $t->integer('posy')->default(0);
            $t->integer('posz')->default(0);
            $t->integer('lookbody')->default(0);
            $t->integer('lookfeet')->default(0);
            $t->integer('lookhead')->default(0);
            $t->integer('looklegs')->default(0);
            $t->integer('looktype')->default(136);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_items', function (Blueprint $t) {
            $t->integer('player_id')->default(0)->index();
            $t->integer('pid')->default(0);
            $t->integer('sid')->default(0)->index();
            $t->integer('itemtype')->default(0);
            $t->integer('count')->default(0);
            $t->binary('attributes');
            $t->primary(['player_id', 'pid', 'sid']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_wheeldata', function (Blueprint $t) {
            $t->integer('player_id')->primary();
            $t->binary('slot');
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_kills', function (Blueprint $t) {
            $t->integer('player_id');
            $t->unsignedBigInteger('time')->default(0);
            $t->integer('target');
            $t->tinyInteger('unavenged')->default(0);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_namelocks', function (Blueprint $t) {
            $t->integer('player_id')->unique();
            $t->string('reason', 255);
            $t->bigInteger('namelocked_at');
            $t->integer('namelocked_by')->index();
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('namelocked_by')->references('id')->on('players')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('player_prey', function (Blueprint $t) {
            $t->integer('player_id');
            $t->tinyInteger('slot');
            $t->tinyInteger('state');
            $t->string('raceid', 250);
            $t->tinyInteger('option');
            $t->tinyInteger('bonus_type');
            $t->tinyInteger('bonus_rarity');
            $t->string('bonus_percentage', 250);
            $t->string('bonus_time', 250);
            $t->bigInteger('free_reroll');
            $t->binary('monster_list')->nullable();
            $t->primary(['player_id', 'slot']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_taskhunt', function (Blueprint $t) {
            $t->integer('player_id');
            $t->tinyInteger('slot');
            $t->tinyInteger('state');
            $t->string('raceid', 250);
            $t->tinyInteger('upgrade');
            $t->tinyInteger('rarity');
            $t->string('kills', 250);
            $t->bigInteger('disabled_time');
            $t->bigInteger('free_reroll');
            $t->binary('monster_list')->nullable();
            $t->primary(['player_id', 'slot']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_bosstiary', function (Blueprint $t) {
            $t->integer('player_id');
            $t->integer('bossIdSlotOne')->default(0);
            $t->integer('bossIdSlotTwo')->default(0);
            $t->integer('removeTimes')->default(1);
            $t->binary('tracker');
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_spells', function (Blueprint $t) {
            $t->integer('player_id')->index();
            $t->string('name', 255);
            $t->primary(['player_id', 'name']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_stash', function (Blueprint $t) {
            $t->integer('player_id');
            $t->integer('item_id');
            $t->integer('item_count');
            $t->primary(['player_id', 'item_id']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('player_storage', function (Blueprint $t) {
            $t->integer('player_id')->default(0);
            $t->unsignedInteger('key')->default(0);
            $t->integer('value')->default(0);
            $t->primary(['player_id', 'key']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('daily_reward_history', function (Blueprint $t) {
            $t->integer('id', true);
            $t->smallInteger('daystreak')->default(0);
            $t->integer('player_id')->index();
            $t->integer('timestamp');
            $t->string('description', 255)->nullable();
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('forge_history', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('player_id');
            $t->integer('action_type')->default(0);
            $t->text('description');
            $t->tinyInteger('is_success')->default(0);
            $t->tinyInteger('bonus')->default(0);
            $t->bigInteger('done_at');
            $t->dateTime('done_at_date')->nullable()->useCurrent();
            $t->unsignedBigInteger('cost')->default(0);
            $t->unsignedBigInteger('gained')->default(0);
            $t->unique(['player_id', 'done_at'], 'unique_player_done_at');
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        $this->dropAll(
            'forge_history', 'daily_reward_history', 'player_storage', 'player_stash', 'player_spells',
            'player_bosstiary', 'player_taskhunt', 'player_prey', 'player_namelocks', 'player_kills',
            'player_wheeldata', 'player_items', 'player_hirelings', 'player_rewards', 'player_inboxitems',
            'player_depotitems', 'player_deaths', 'player_charms',
        );
    }
};
