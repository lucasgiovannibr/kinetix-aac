<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Char Bazaar do Canary (schema.sql). Ignorado se as tabelas já existirem. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('character_auctions', function (Blueprint $t) {
            $t->increments('id');
            $t->integer('player_id')->index();
            $t->unsignedInteger('seller_account_id');
            $t->unsignedTinyInteger('status')->default(0);
            $t->unsignedInteger('start_bid');
            $t->unsignedInteger('current_bid')->default(0);
            $t->unsignedInteger('bid_limit')->default(0);
            $t->unsignedInteger('bidder_account_id')->nullable();
            $t->unsignedInteger('fee');
            $t->unsignedTinyInteger('commission_percent');
            $t->unsignedBigInteger('created_at');
            $t->unsignedBigInteger('start_at');
            $t->unsignedBigInteger('end_at');
            $t->unsignedBigInteger('payment_due_at')->default(0);
            $t->unsignedBigInteger('finished_at')->default(0);
            $t->index(['seller_account_id', 'status']);
            $t->index(['status', 'end_at']);
        });

        $this->create('character_auction_highlights', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('auction_id')->index();
            $t->unsignedTinyInteger('kind');
            $t->unsignedTinyInteger('position');
            $t->unsignedSmallInteger('item_id')->default(0);
            $t->unsignedTinyInteger('tier')->default(0);
            $t->unsignedInteger('amount')->default(0);
            $t->unsignedSmallInteger('highlight_id')->default(0);
            $t->unsignedTinyInteger('category')->default(0);
            $t->string('text', 255)->default('');
        });

        $this->create('character_auction_bids', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedInteger('auction_id')->index();
            $t->unsignedInteger('account_id')->index();
            $t->unsignedInteger('bid_limit');
            $t->unsignedInteger('reserved');
            $t->unsignedBigInteger('created_at');
        });
    }

    public function down(): void
    {
        $this->dropAll('character_auction_bids', 'character_auction_highlights', 'character_auctions');
    }
};
