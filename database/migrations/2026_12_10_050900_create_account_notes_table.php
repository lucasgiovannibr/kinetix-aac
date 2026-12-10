<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Notas internas da equipe sobre uma conta (o jogador nunca vê). Fixadas aparecem na ficha e nos tickets. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_notes', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('account_id')->index();
            $t->text('body');
            $t->boolean('pinned')->default(false);
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_notes');
    }
};
