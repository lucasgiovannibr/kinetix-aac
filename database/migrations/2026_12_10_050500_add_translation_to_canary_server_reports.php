<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Tradução que o jogador escreve ao denunciar uma fala ou texto em outro idioma. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        if ($this->schema()->hasColumn('server_reports', 'translation')) {
            return;
        }

        $this->schema()->table('server_reports', function (Blueprint $t) {
            $t->text('translation')->nullable()->after('statement');
        });
    }

    public function down(): void
    {
        $this->schema()->table('server_reports', fn (Blueprint $t) => $t->dropColumn('translation'));
    }
};
