<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('changelogs', function (Blueprint $table) {
            $table->id();
            // client = cliente que o jogador baixa; server = alterações aplicadas no server save.
            $table->string('type', 10);
            $table->string('version', 20);
            // Uma alteração por linha.
            $table->text('entries');
            // null = rascunho (não aparece no site).
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['type', 'version']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('changelogs');
    }
};
