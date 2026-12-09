<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Coins presas por leilões do Char Bazaar (taxa do vendedor e reserva dos lances). Migração 63 do servidor. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        if ($this->schema()->hasColumn('accounts', 'coins_reserved')) {
            return;
        }

        $this->schema()->table('accounts', function (Blueprint $t) {
            $t->unsignedInteger('coins_reserved')->default(0)->after('coins_transferable');
        });
    }

    public function down(): void
    {
        // A coluna pertence ao schema do servidor: não é removida.
    }
};
