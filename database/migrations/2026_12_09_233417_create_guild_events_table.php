<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Registro de eventos da guilda feitos pelo site (entradas, saídas, ranks, guerras...). Nomes guardados como texto,
        // para o registro continuar legível depois que o personagem muda de nome, sai ou é excluído.
        Schema::create('guild_events', function (Blueprint $table) {
            $table->id();
            $table->integer('guild_id')->index();
            $table->string('type', 40);
            $table->string('actor')->nullable();
            $table->string('target')->nullable();
            $table->string('detail')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('guild_events');
    }
};
