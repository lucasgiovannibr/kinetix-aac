<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Relatórios de erro enviados pelo client depois de um fechamento inesperado (janela "Error Report"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_crash_reports', function (Blueprint $t) {
            $t->id();
            $t->boolean('full')->default(false)->index();
            $t->string('app_version', 60)->nullable();
            $t->string('operating_system', 120)->nullable();
            $t->string('exception', 160)->nullable()->index();
            $t->text('minimal');
            $t->string('character_name', 40)->nullable();
            $t->text('comment')->nullable();
            $t->mediumText('report')->nullable();
            $t->timestamps();
            $t->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_crash_reports');
    }
};
