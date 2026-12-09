<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 2FA da conta: 'app' (TOTP, segredo criptografado) ou 'email' (código enviado a cada login).
        Schema::create('account_two_factor', function (Blueprint $table) {
            $table->unsignedInteger('account_id')->primary();
            $table->string('method', 8);
            $table->text('secret')->nullable();
            $table->unsignedBigInteger('last_step')->default(0); // impede reusar o mesmo código do app
            $table->timestamps();
        });

        // Informações pessoais (só aparecem para o dono da conta).
        Schema::create('account_profiles', function (Blueprint $table) {
            $table->unsignedInteger('account_id')->primary();
            $table->string('full_name', 80)->nullable();
            $table->string('country', 60)->nullable();
            $table->string('phone', 24)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_profiles');
        Schema::dropIfExists('account_two_factor');
    }
};
