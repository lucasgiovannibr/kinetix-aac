<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Banimentos de conta e lista VIP (depende de accounts e players). */
return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('account_bans', function (Blueprint $t) {
            $t->unsignedInteger('account_id')->primary();
            $t->string('reason', 255);
            $t->bigInteger('banned_at');
            $t->bigInteger('expires_at');
            $t->integer('banned_by')->index();
            $t->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('banned_by')->references('id')->on('players')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('account_ban_history', function (Blueprint $t) {
            $t->integer('id', true);
            $t->unsignedInteger('account_id')->index();
            $t->string('reason', 255);
            $t->bigInteger('banned_at');
            $t->bigInteger('expired_at');
            $t->integer('banned_by')->index();
            $t->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete()->cascadeOnUpdate();
            $t->foreign('banned_by')->references('id')->on('players')->cascadeOnDelete()->cascadeOnUpdate();
        });

        $this->create('account_viplist', function (Blueprint $t) {
            $t->unsignedInteger('account_id')->index()->comment('id of account whose viplist entry it is');
            $t->integer('player_id')->index()->comment('id of target player of viplist entry');
            $t->string('description', 128)->default('');
            $t->unsignedTinyInteger('icon')->default(0);
            $t->tinyInteger('notify')->default(0);
            $t->unique(['account_id', 'player_id']);
            $t->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
        });

        // O schema.sql usa PK composta (id, account_id); aqui `id` é a PK e (id, account_id) é UNIQUE,
        // o que continua servindo de alvo da FK de account_vipgrouplist.
        $this->create('account_vipgroups', function (Blueprint $t) {
            $t->unsignedInteger('id', true);
            $t->unsignedInteger('account_id')->comment('id of account whose vip group entry it is');
            $t->string('name', 128);
            $t->boolean('customizable')->default(true);
            $t->unique(['id', 'account_id']);
            $t->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
        });

        $this->create('account_vipgrouplist', function (Blueprint $t) {
            $t->unsignedInteger('account_id')->index()->comment('id of account whose viplist entry it is');
            $t->integer('player_id')->index()->comment('id of target player of viplist entry');
            $t->unsignedInteger('vipgroup_id')->index()->comment('id of vip group that player belongs');
            $t->unique(['account_id', 'player_id', 'vipgroup_id']);
            $t->foreign('player_id')->references('id')->on('players')->cascadeOnDelete();
            $t->foreign(['vipgroup_id', 'account_id'])->references(['id', 'account_id'])->on('account_vipgroups')->cascadeOnDelete();
        });

        // Toda conta nova ganha os 3 grupos VIP padrão (inclusive as criadas pelo cadastro do site).
        $this->createTrigger('oncreate_accounts', <<<'SQL'
CREATE TRIGGER `oncreate_accounts` AFTER INSERT ON `accounts` FOR EACH ROW BEGIN
    INSERT INTO `account_vipgroups` (`account_id`, `name`, `customizable`) VALUES (NEW.`id`, 'Enemies', 0);
    INSERT INTO `account_vipgroups` (`account_id`, `name`, `customizable`) VALUES (NEW.`id`, 'Friends', 0);
    INSERT INTO `account_vipgroups` (`account_id`, `name`, `customizable`) VALUES (NEW.`id`, 'Trading Partner', 0);
END
SQL);
    }

    public function down(): void
    {
        $this->dropTrigger('oncreate_accounts');
        $this->dropAll('account_vipgrouplist', 'account_vipgroups', 'account_viplist', 'account_ban_history', 'account_bans');
    }
};
