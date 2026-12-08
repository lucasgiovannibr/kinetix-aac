<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Base das migrations do banco do jogo (conexão `canary`), espelhando o schema.sql do Canary (db_version 59).
 *
 * - `create()` é idempotente: se a tabela já existe (banco criado pelo schema.sql do servidor) ela é ignorada,
 *   então `php artisan migrate` é seguro tanto em banco vazio quanto em banco já existente.
 * - Triggers só são criados em MySQL/MariaDB (o SQLite dos testes não precisa deles).
 */
abstract class CanaryMigration extends Migration
{
    protected $connection = 'canary';

    protected function schema(): Builder
    {
        return Schema::connection('canary');
    }

    protected function create(string $table, Closure $definition): void
    {
        if ($this->schema()->hasTable($table)) {
            return;
        }

        $this->schema()->create($table, function (Blueprint $t) use ($definition) {
            // Igual ao schema.sql do Canary (ignorado fora do MySQL).
            $t->engine = 'InnoDB';
            $t->charset = 'utf8';
            $t->collation = 'utf8_general_ci';
            $definition($t);
        });
    }

    protected function dropAll(string ...$tables): void
    {
        foreach ($tables as $table) {
            $this->schema()->dropIfExists($table);
        }
    }

    protected function isMysql(): bool
    {
        return in_array(DB::connection('canary')->getDriverName(), ['mysql', 'mariadb'], true);
    }

    /** Cria um trigger (somente MySQL/MariaDB), substituindo um já existente. */
    protected function createTrigger(string $name, string $sql): void
    {
        if (! $this->isMysql()) {
            return;
        }

        DB::connection('canary')->unprepared("DROP TRIGGER IF EXISTS `{$name}`");
        DB::connection('canary')->unprepared($sql);
    }

    protected function dropTrigger(string ...$names): void
    {
        if (! $this->isMysql()) {
            return;
        }

        foreach ($names as $name) {
            DB::connection('canary')->unprepared("DROP TRIGGER IF EXISTS `{$name}`");
        }
    }
}
