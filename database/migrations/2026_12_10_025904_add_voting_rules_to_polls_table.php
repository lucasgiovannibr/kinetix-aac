<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tipos de votação (escolha única, múltipla ou ranking), quando o resultado aparece, troca de voto e regras extras
     * de quem vota. Um voto passa a ser uma linha por opção escolhida (com a posição no ranking).
     */
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->string('type', 10)->default('single')->after('description');
            $table->unsignedTinyInteger('max_choices')->nullable()->after('type');
            $table->string('results_visibility', 12)->default('after_vote')->after('max_choices');
            $table->boolean('allow_vote_change')->default(false)->after('results_visibility');
            $table->boolean('vip_only')->default(false)->after('min_level');
            $table->unsignedSmallInteger('min_account_days')->default(0)->after('vip_only');
        });

        Schema::table('poll_votes', function (Blueprint $table) {
            $table->unsignedTinyInteger('preference')->nullable()->after('account_id');
            // O índice novo começa por poll_id, então a chave estrangeira continua coberta ao remover o antigo.
            $table->unique(['poll_id', 'account_id', 'poll_option_id']);
            $table->dropUnique(['poll_id', 'account_id']);
            $table->index(['poll_id', 'account_id']);
        });
    }

    public function down(): void
    {
        Schema::table('poll_votes', function (Blueprint $table) {
            $table->dropIndex(['poll_id', 'account_id']);
            $table->unique(['poll_id', 'account_id']);
            $table->dropUnique(['poll_id', 'account_id', 'poll_option_id']);
            $table->dropColumn('preference');
        });

        Schema::table('polls', function (Blueprint $table) {
            $table->dropColumn(['type', 'max_choices', 'results_visibility', 'allow_vote_change', 'vip_only', 'min_account_days']);
        });
    }
};
