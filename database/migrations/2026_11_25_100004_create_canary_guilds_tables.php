<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('guilds', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('level')->default(1);
            $t->string('name', 255)->unique();
            $t->integer('ownerid')->unique();
            $t->integer('creationdata');
            $t->string('motd', 255)->default('');
            $t->integer('residence')->default(0);
            $t->unsignedBigInteger('balance')->default(0);
            $t->integer('points')->default(0);
            $t->foreign('ownerid')->references('id')->on('players')->cascadeOnDelete();
        });

        $this->create('guild_wars', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('guild1')->default(0)->index();
            $t->integer('guild2')->default(0)->index();
            $t->string('name1', 255);
            $t->string('name2', 255);
            $t->unsignedTinyInteger('status')->default(0);
            $t->bigInteger('started')->default(0);
            $t->bigInteger('ended')->default(0);
            $t->unsignedSmallInteger('frags_limit')->default(0);
            $t->unsignedBigInteger('payment')->default(0);
            $t->unsignedTinyInteger('duration_days')->default(0);
        });

        $this->create('guildwar_kills', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('killer', 50);
            $t->string('target', 50);
            $t->integer('killerguild')->default(0);
            $t->integer('targetguild')->default(0);
            $t->integer('warid')->default(0)->index();
            $t->bigInteger('time');
            $t->foreign('warid')->references('id')->on('guild_wars')->cascadeOnDelete();
        });

        $this->create('guild_invites', function (Blueprint $t) {
            $t->integer('player_id')->default(0);
            $t->integer('guild_id')->default(0)->index();
            $t->integer('date');
            $t->primary(['player_id', 'guild_id']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            $t->foreign('guild_id')->references('id')->on('guilds')->cascadeOnDelete();
        });

        $this->create('guild_ranks', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('guild_id')->index()->comment('guild');
            $t->string('name', 255)->comment('rank name');
            $t->integer('level')->comment('rank level - leader, vice, member, maybe something else');
            $t->foreign('guild_id')->references('id')->on('guilds')->cascadeOnDelete();
        });

        $this->create('guild_membership', function (Blueprint $t) {
            $t->integer('player_id')->primary();
            $t->integer('guild_id')->index();
            $t->integer('rank_id')->index();
            $t->string('nick', 15)->default('');
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('guild_id')->references('id')->on('guilds')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('rank_id')->references('id')->on('guild_ranks')->cascadeOnDelete()->cascadeOnUpdate();
        });

        // Toda guild nova ganha os 3 ranks padrão.
        $this->createTrigger('oncreate_guilds', <<<'SQL'
CREATE TRIGGER `oncreate_guilds` AFTER INSERT ON `guilds` FOR EACH ROW BEGIN
    INSERT INTO `guild_ranks` (`name`, `level`, `guild_id`) VALUES ('The Leader', 3, NEW.`id`);
    INSERT INTO `guild_ranks` (`name`, `level`, `guild_id`) VALUES ('Vice-Leader', 2, NEW.`id`);
    INSERT INTO `guild_ranks` (`name`, `level`, `guild_id`) VALUES ('Member', 1, NEW.`id`);
END
SQL);
    }

    public function down(): void
    {
        $this->dropTrigger('oncreate_guilds');
        $this->dropAll('guild_membership', 'guild_ranks', 'guild_invites', 'guildwar_kills', 'guild_wars', 'guilds');
    }
};
