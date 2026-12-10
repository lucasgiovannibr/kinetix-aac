<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Equipe do site: uma linha por conta, com o cargo e os mundos onde ele vale (null = todos).
        Schema::create('staff_members', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->unique();
            $table->string('role', 32);
            $table->json('worlds')->nullable();
            $table->unsignedInteger('added_by')->nullable();
            $table->timestamps();
        });

        // Log de auditoria: tudo o que a equipe faz. Só recebe linhas novas; nada é editado nem apagado.
        Schema::create('staff_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->nullable()->index();
            $table->string('action', 64)->index();
            $table->string('world', 64)->nullable();
            $table->string('target_type', 32)->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_label')->nullable();
            $table->text('reason')->nullable();
            $table->json('data')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            $table->index(['target_type', 'target_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_audit_logs');
        Schema::dropIfExists('staff_members');
    }
};
