<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pacote 4 do suporte: problemas conhecidos (avisados antes de abrir ticket), tickets mesclados, tickets vindos do
 * jogo (Ctrl+R e relatório de bug) e candidaturas a tutor em tela própria.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('known_issues', function (Blueprint $t) {
            $t->id();
            $t->string('title', 120);
            $t->text('body');
            $t->string('category', 20)->nullable();
            $t->timestamp('resolved_at')->nullable()->index();
            $t->unsignedInteger('created_by')->nullable();
            $t->timestamps();
        });

        Schema::table('tickets', function (Blueprint $t) {
            $t->foreignId('known_issue_id')->nullable()->after('shop_order_id')->constrained()->nullOnDelete();
            $t->unsignedBigInteger('merged_into_id')->nullable()->after('known_issue_id')->index();
            $t->string('source', 8)->default('site')->after('merged_into_id');
        });

        Schema::create('tutor_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('account_id')->unique();
            $t->string('character_name', 30);
            $t->unsignedTinyInteger('hours_per_week');
            $t->string('languages', 100);
            $t->text('experience');
            $t->text('motivation');
            $t->string('status', 10)->default('pending')->index();
            $t->string('note', 255)->nullable();
            $t->unsignedInteger('decided_by')->nullable();
            $t->timestamp('decided_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_applications');
        Schema::table('tickets', function (Blueprint $t) {
            $t->dropConstrainedForeignId('known_issue_id');
            $t->dropColumn(['merged_into_id', 'source']);
        });
        Schema::dropIfExists('known_issues');
    }
};
