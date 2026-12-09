<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Último login no site por conta (o Canary só guarda o login no jogo).
        Schema::create('account_web_logins', function (Blueprint $table) {
            $table->unsignedInteger('account_id')->primary();
            $table->timestamp('last_login_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_web_logins');
    }
};
