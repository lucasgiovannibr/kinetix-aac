<?php

use App\Support\CanaryMigration;
use Illuminate\Database\Schema\Blueprint;

/** Estado global do mundo: boosted do dia e storage global. */
return new class extends CanaryMigration
{
    public function up(): void
    {
        $this->create('boosted_boss', function (Blueprint $t) {
            $t->text('boostname')->nullable();
            $t->string('date', 250)->default('')->primary();
            $t->string('raceid', 250)->default('');
            $t->integer('looktypeEx')->default(0);
            $t->integer('looktype')->default(136);
            $t->integer('lookfeet')->default(0);
            $t->integer('looklegs')->default(0);
            $t->integer('lookhead')->default(0);
            $t->integer('lookbody')->default(0);
            $t->integer('lookaddons')->default(0);
            $t->integer('lookmount')->nullable()->default(0);
        });

        $this->create('boosted_creature', function (Blueprint $t) {
            $t->text('boostname')->nullable();
            $t->string('date', 250)->default('')->primary();
            $t->string('raceid', 250)->default('');
            $t->integer('looktype')->default(136);
            $t->integer('lookfeet')->default(0);
            $t->integer('looklegs')->default(0);
            $t->integer('lookhead')->default(0);
            $t->integer('lookbody')->default(0);
            $t->integer('lookaddons')->default(0);
            $t->integer('lookmount')->nullable()->default(0);
        });

        $this->create('global_storage', function (Blueprint $t) {
            $t->string('key', 32)->unique();
            $t->text('value');
        });

        // Linha inicial que o schema.sql cria; o servidor a substitui pelo boosted do dia.
        $db = $this->schema()->getConnection();
        $db->table('boosted_boss')->insertOrIgnore(['boostname' => 'default', 'date' => '0', 'raceid' => '0']);
        $db->table('boosted_creature')->insertOrIgnore(['boostname' => 'default', 'date' => '0', 'raceid' => '0']);
    }

    public function down(): void
    {
        $this->dropAll('global_storage', 'boosted_creature', 'boosted_boss');
    }
};
