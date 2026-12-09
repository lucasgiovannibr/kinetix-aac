<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Badges que o dono escolheu NÃO mostrar na página do personagem (por padrão todas aparecem).
        Schema::create('account_badge_hidden', function (Blueprint $table) {
            $table->unsignedInteger('account_id');
            $table->unsignedTinyInteger('badge_id');
            $table->primary(['account_id', 'badge_id']);
        });

        // Exclusões de conta agendadas; `ot:delete-characters` conclui quando o prazo vence.
        Schema::create('account_deletions', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->unique();
            $table->timestamp('delete_at')->index();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_deletions');
        Schema::dropIfExists('account_badge_hidden');
    }
};
