<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** server_config, accounts e tabelas ligadas só à conta (coins, loja, sessões do client, kv_store) + towns. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('server_config', function (Blueprint $t) {
            $t->string('config', 50)->primary();
            $t->string('value', 256)->default('');
        });

        $this->create('accounts', function (Blueprint $t) {
            $t->unsignedInteger('id', true);
            $t->string('name', 32)->unique();
            $t->string('password', 255);
            $t->string('email', 255)->default('')->index();
            $t->integer('premdays')->default(0);
            $t->integer('premdays_purchased')->default(0);
            $t->unsignedInteger('lastday')->default(0);
            $t->unsignedTinyInteger('type')->default(1);
            $t->unsignedInteger('coins')->default(0);
            $t->unsignedInteger('coins_transferable')->default(0);
            $t->unsignedInteger('tournament_coins')->default(0);
            $t->unsignedInteger('creation')->default(0);
            $t->integer('recruiter')->nullable()->default(0);
            $t->integer('house_bid_id')->default(0);
            $t->index('password');
        });

        $this->create('coins_transactions', function (Blueprint $t) {
            $t->unsignedInteger('id', true);
            $t->unsignedInteger('account_id')->index();
            $t->unsignedTinyInteger('type');
            $t->unsignedTinyInteger('coin_type')->default(1);
            $t->unsignedInteger('amount');
            $t->string('description', 3500);
            $t->timestamp('timestamp')->useCurrent();
            $t->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
        });

        $this->create('store_history', function (Blueprint $t) {
            $t->integer('id', true);
            $t->unsignedInteger('account_id')->index();
            $t->smallInteger('mode')->default(0);
            $t->string('description', 3500);
            $t->tinyInteger('coin_type')->default(0);
            $t->integer('coin_amount');
            $t->unsignedBigInteger('time');
            $t->integer('timestamp')->default(0);
            $t->integer('coins')->default(0);
            $t->foreign('account_id')->references('id')->on('accounts')->cascadeOnDelete();
        });

        // Sessões do login do client (authType = "session"): id = sha256 da chave entregue ao client.
        $this->create('account_sessions', function (Blueprint $t) {
            $t->string('id', 191)->primary();
            $t->unsignedInteger('account_id');
            $t->unsignedBigInteger('expires');
        });

        $this->create('kv_store', function (Blueprint $t) {
            $t->string('key_name', 191)->primary();
            $t->bigInteger('timestamp');
            $t->rawColumn('value', 'longblob');
        });

        $this->create('towns', function (Blueprint $t) {
            $t->integer('id', true);
            $t->string('name', 255)->unique();
            $t->integer('posx')->default(0);
            $t->integer('posy')->default(0);
            $t->integer('posz')->default(0);
        });

        // db_version 59 = schema atual do Canary (o servidor só roda suas migrations Lua se for menor).
        $this->schema()->getConnection()->table('server_config')->insertOrIgnore([
            ['config' => 'db_version', 'value' => '59'],
            ['config' => 'motd_hash', 'value' => ''],
            ['config' => 'motd_num', 'value' => '0'],
            ['config' => 'players_record', 'value' => '0'],
        ]);
    }

    public function down(): void
    {
        $this->dropAll('towns', 'kv_store', 'account_sessions', 'store_history', 'coins_transactions', 'accounts', 'server_config');
    }
};
