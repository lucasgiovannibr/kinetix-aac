<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Trava da equipe: com o perfil travado, líder e vice não mudam descrição, mensagem do dia nem logo. */
    public function up(): void
    {
        Schema::table('guild_profiles', function (Blueprint $table) {
            $table->timestamp('locked_at')->nullable()->after('applications_open');
            $table->string('locked_reason', 200)->nullable()->after('locked_at');
        });
    }

    public function down(): void
    {
        Schema::table('guild_profiles', function (Blueprint $table) {
            $table->dropColumn(['locked_at', 'locked_reason']);
        });
    }
};
