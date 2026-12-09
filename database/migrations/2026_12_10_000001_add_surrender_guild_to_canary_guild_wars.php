<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Guilda que se rendeu numa guerra (0 = ninguém). O Canary lista as colunas nas queries, então a coluna extra não o afeta. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        if ($this->schema()->hasColumn('guild_wars', 'surrender_guild')) {
            return;
        }

        $this->schema()->table('guild_wars', function (Blueprint $t) {
            $t->integer('surrender_guild')->default(0)->after('duration_days');
        });
    }

    public function down(): void
    {
        if ($this->schema()->hasColumn('guild_wars', 'surrender_guild')) {
            $this->schema()->table('guild_wars', fn (Blueprint $t) => $t->dropColumn('surrender_guild'));
        }
    }
};
