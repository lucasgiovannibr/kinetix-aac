<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Ajustes grandes de coins esperando a aprovação de outra pessoa da equipe (ot.admin.coins_approval_threshold). */
    public function up(): void
    {
        Schema::create('coin_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('account_id')->index();
            $table->string('account_name');
            // Com sinal: negativo é tirar coins.
            $table->integer('amount');
            $table->string('column', 32);
            $table->string('reason', 200);
            // pending | approved | rejected | cancelled
            $table->string('status', 12)->default('pending')->index();
            $table->unsignedInteger('requested_by');
            $table->unsignedInteger('decided_by')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 200)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('coin_approvals');
    }
};
