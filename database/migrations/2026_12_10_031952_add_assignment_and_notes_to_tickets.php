<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Quem da equipe está cuidando do ticket (conta do Canary) e notas internas na conversa (só a equipe vê).
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->unsignedInteger('assigned_to')->nullable()->index()->after('status');
        });

        Schema::table('ticket_messages', function (Blueprint $table) {
            $table->boolean('internal')->default(false)->after('from_staff');
        });
    }

    public function down(): void
    {
        Schema::table('ticket_messages', fn (Blueprint $table) => $table->dropColumn('internal'));
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['assigned_to']);
            $table->dropColumn('assigned_to');
        });
    }
};
