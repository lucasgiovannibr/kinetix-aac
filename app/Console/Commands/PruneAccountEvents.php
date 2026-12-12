<?php

namespace App\Console\Commands;

use App\Models\AccountEvent;
use Illuminate\Console\Command;

class PruneAccountEvents extends Command
{
    protected $signature = 'ot:prune-account-events';

    protected $description = 'Apaga os acessos antigos do histórico das contas e tira o IP dos outros eventos (ot.account_events.days)';

    public function handle(): int
    {
        $days = (int) config('ot.account_events.days');
        if ($days <= 0) {
            $this->info('Limpeza desligada.');

            return self::SUCCESS;
        }

        $this->info('Acessos apagados: '.AccountEvent::prune($days));

        return self::SUCCESS;
    }
}
