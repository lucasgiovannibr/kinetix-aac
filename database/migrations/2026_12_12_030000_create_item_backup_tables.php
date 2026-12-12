<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cópias dos itens dos personagens e as devoluções feitas pela equipe a partir delas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('item_snapshots', function (Blueprint $t) {
            $t->id();
            $t->integer('player_id');
            // Dono na hora da cópia: personagem vendido no Bazaar não devolve itens do dono anterior.
            $t->unsignedInteger('account_id');
            // auto | manual | restore (tirada antes de uma devolução)
            $t->string('reason', 10)->default('auto');
            $t->unsignedInteger('items');
            $t->char('hash', 40);
            // JSON comprimido (zlib) em base64: ver App\Models\ItemSnapshot::rows()
            $t->longText('data');
            $t->dateTime('taken_at')->index();
            $t->index(['player_id', 'taken_at']);
        });

        Schema::create('item_restores', function (Blueprint $t) {
            $t->id();
            $t->integer('player_id')->index();
            $t->string('player_name', 60);
            $t->unsignedInteger('account_id')->index();
            $t->unsignedBigInteger('snapshot_id');
            $t->dateTime('snapshot_taken_at');
            $t->json('items');
            // Faixa de sid usada em player_inboxitems: enquanto existir, o jogo ainda não carregou os itens.
            $t->unsignedInteger('first_sid');
            $t->unsignedInteger('last_sid');
            // waiting | delivered | lost | undone
            $t->string('status', 10)->default('waiting')->index();
            $t->string('reason', 255);
            $t->unsignedInteger('created_by');
            $t->unsignedInteger('undone_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('item_restores');
        Schema::dropIfExists('item_snapshots');
    }
};
