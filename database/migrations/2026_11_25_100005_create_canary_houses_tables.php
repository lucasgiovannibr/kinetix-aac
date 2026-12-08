<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

return new class extends CanaryMigration
{
    public function up(): void
    {
        // As linhas de `houses` são criadas pelo servidor a partir do mapa ao iniciar.
        $this->create('houses', function (Blueprint $t) {
            $t->integer('id', true);
            $t->integer('owner')->index();
            $t->integer('new_owner')->default(-1);
            $t->unsignedInteger('paid')->default(0);
            $t->integer('warnings')->default(0);
            $t->string('name', 255);
            $t->integer('rent')->default(0);
            $t->integer('town_id')->default(0)->index();
            $t->integer('size')->default(0);
            $t->integer('guildid')->nullable();
            $t->integer('beds')->default(0);
            $t->integer('bidder')->default(0);
            $t->string('bidder_name', 255)->default('');
            $t->integer('highest_bid')->default(0);
            $t->integer('internal_bid')->default(0);
            $t->integer('bid_end_date')->default(0);
            $t->unsignedSmallInteger('state')->default(0);
            $t->tinyInteger('transfer_status')->nullable()->default(0);
        });

        $this->create('house_lists', function (Blueprint $t) {
            $t->integer('house_id');
            $t->integer('listid');
            $t->bigInteger('version')->default(0)->index();
            $t->text('list');
            $t->primary(['house_id', 'listid']);
            $t->foreign('house_id')->references('id')->on('houses')->cascadeOnDelete();
        });

        $this->create('tile_store', function (Blueprint $t) {
            $t->integer('house_id')->index();
            $t->rawColumn('data', 'longblob');
            $t->foreign('house_id')->references('id')->on('houses')->cascadeOnDelete();
        });

        // Ao apagar um personagem, as casas dele ficam sem dono.
        $this->createTrigger('ondelete_players', <<<'SQL'
CREATE TRIGGER `ondelete_players` BEFORE DELETE ON `players` FOR EACH ROW BEGIN
    UPDATE `houses` SET `owner` = 0 WHERE `owner` = OLD.`id`;
END
SQL);
    }

    public function down(): void
    {
        $this->dropTrigger('ondelete_players');
        $this->dropAll('tile_store', 'house_lists', 'houses');
    }
};
