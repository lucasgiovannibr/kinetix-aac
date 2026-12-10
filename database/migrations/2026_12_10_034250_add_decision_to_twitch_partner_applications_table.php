<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Quem da equipe decidiu a inscrição (conta do Canary) e quando.
     */
    public function up(): void
    {
        Schema::table('twitch_partner_applications', function (Blueprint $table) {
            $table->unsignedInteger('decided_by')->nullable()->after('note');
            $table->timestamp('decided_at')->nullable()->after('decided_by');
        });
    }

    public function down(): void
    {
        Schema::table('twitch_partner_applications', fn (Blueprint $table) => $table->dropColumn(['decided_by', 'decided_at']));
    }
};
