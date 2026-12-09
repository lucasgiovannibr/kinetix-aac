<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Game Codes: criados pelo comando `ot:game-code`, resgatados em /account/game-code.
        Schema::create('game_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->unsignedInteger('coins')->default(0);
            $table->unsignedInteger('vip_days')->default(0);
            $table->unsignedInteger('max_uses')->default(1);
            $table->unsignedInteger('uses')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });
        Schema::create('game_code_redemptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_code_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('account_id')->index();
            $table->unsignedBigInteger('shop_order_id')->nullable();
            $table->timestamps();
            $table->unique(['game_code_id', 'account_id']);
        });

        // Recovery Key: só o hash fica guardado. A chave em texto aparece uma única vez para o dono.
        Schema::create('account_recovery_keys', function (Blueprint $table) {
            $table->unsignedInteger('account_id')->primary();
            $table->string('key_hash');
            $table->unsignedBigInteger('shop_order_id')->nullable()->unique();
            $table->text('reveal')->nullable(); // chave criptografada até o dono confirmar que anotou
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_recovery_keys');
        Schema::dropIfExists('game_code_redemptions');
        Schema::dropIfExists('game_codes');
    }
};
