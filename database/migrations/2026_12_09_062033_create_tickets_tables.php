<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tickets de suporte (banco do site). account_id = id da conta do Canary.
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->index();
            // bug | report (denúncia) | account | payment | suggestion | other
            $table->string('category', 16);
            $table->string('subject', 120);
            // Personagem envolvido (opcional, texto livre: pode ser de outra conta numa denúncia)
            $table->string('character_name', 30)->nullable();
            // open (aguardando equipe) | answered (equipe respondeu) | closed
            $table->string('status', 16)->default('open')->index();
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->boolean('from_staff')->default(false);
            $table->string('author', 64);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_messages');
        Schema::dropIfExists('tickets');
    }
};
