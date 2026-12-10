<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Retrato de cada mundo a cada 5 minutos (ot:snapshot-worlds): jogadores online e se o servidor respondia. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('world_snapshots', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('world_id');
            $t->unsignedInteger('online')->default(0);
            $t->boolean('up');
            $t->dateTime('taken_at');
            $t->index(['world_id', 'taken_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('world_snapshots');
    }
};
