<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Nomes e palavras que não podem ser usados em personagens e guildas. */
    public function up(): void
    {
        Schema::create('forbidden_names', function (Blueprint $table) {
            $table->id();
            // Sempre em minúsculas, com espaços simples.
            $table->string('term', 30);
            // exact (o nome inteiro) | word (uma das palavras) | contains (em qualquer parte)
            $table->string('match', 10)->default('word');
            $table->string('reason', 120)->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->unique(['term', 'match']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forbidden_names');
    }
};
