<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Senha temporária: entra no client sem revelar a senha da conta. Uma ativa por conta.
        Schema::create('account_temp_passwords', function (Blueprint $table) {
            $table->unsignedInteger('account_id')->primary();
            $table->string('password_hash');
            $table->timestamp('expires_at');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        // Contas sociais vinculadas (login por Google/Discord).
        Schema::create('account_connections', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->index();
            $table->string('provider', 16);
            $table->string('provider_id', 64);
            $table->string('provider_name')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_id']);
            $table->unique(['account_id', 'provider']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_connections');
        Schema::dropIfExists('account_temp_passwords');
    }
};
