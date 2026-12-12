<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Agenda do servidor: eventos e manutenções marcados pela equipe. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_events', function (Blueprint $t) {
            $t->id();
            $t->string('title', 60);
            $t->string('description', 300)->nullable();
            // maintenance | special | seasonal | bonus | global | boss | pvp
            $t->string('type', 12);
            // null = todos os mundos
            $t->unsignedInteger('world_id')->nullable();
            // dateTime, e não timestamp: o MySQL poderia mudar o primeiro timestamp sozinho a cada edição.
            $t->dateTime('starts_at')->index();
            $t->dateTime('ends_at')->index();
            // Horas antes do início em que o aviso aparece no topo do site; null = sem aviso.
            $t->unsignedSmallInteger('notice_hours')->nullable();
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_events');
    }
};
