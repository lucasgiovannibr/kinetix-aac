<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Engajamento: enquete em destaque (página inicial e client), recompensa em coins por votar, modo quiz
     * (opção correta e explicação) e o registro de quanto cada conta recebeu.
     */
    public function up(): void
    {
        Schema::table('polls', function (Blueprint $table) {
            $table->text('explanation')->nullable()->after('description');
            $table->boolean('featured')->default(false)->after('min_account_days');
            $table->unsignedInteger('reward_coins')->default(0)->after('featured');
            $table->boolean('reward_correct_only')->default(false)->after('reward_coins');
        });

        Schema::table('poll_options', function (Blueprint $table) {
            $table->boolean('is_correct')->default(false)->after('image_path');
        });

        Schema::table('poll_votes', function (Blueprint $table) {
            $table->unsignedInteger('reward_coins')->default(0)->after('preference');
        });
    }

    public function down(): void
    {
        Schema::table('poll_votes', fn (Blueprint $table) => $table->dropColumn('reward_coins'));
        Schema::table('poll_options', fn (Blueprint $table) => $table->dropColumn('is_correct'));
        Schema::table('polls', function (Blueprint $table) {
            $table->dropColumn(['explanation', 'featured', 'reward_coins', 'reward_correct_only']);
        });
    }
};
