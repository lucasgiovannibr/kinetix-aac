<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Prioridade (define o prazo de resposta), avaliação do atendimento pelo jogador e pedidos de recuperação
     * feitos sem login (contato por e-mail e link secreto para acompanhar).
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->string('priority', 8)->default('normal')->after('status');
            $table->unsignedTinyInteger('rating')->nullable()->after('shop_order_id');
            $table->string('rating_comment', 500)->nullable()->after('rating');
            $table->timestamp('rated_at')->nullable()->after('rating_comment');
            $table->string('guest_email')->nullable()->after('rated_at');
            $table->text('access_token')->nullable()->after('guest_email');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['priority', 'rating', 'rating_comment', 'rated_at', 'guest_email', 'access_token']);
        });
    }
};
