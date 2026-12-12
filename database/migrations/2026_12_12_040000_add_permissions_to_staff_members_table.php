<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Exceções ao cargo de cada membro da equipe: {"players.ban": true, "players.support": false}. Null = igual ao cargo. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_members', fn (Blueprint $table) => $table->json('permissions')->nullable()->after('role'));
    }

    public function down(): void
    {
        Schema::table('staff_members', fn (Blueprint $table) => $table->dropColumn('permissions'));
    }
};
