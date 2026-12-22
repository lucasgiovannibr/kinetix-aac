<?php

namespace App\Console\Commands;

use App\Models\ClientCrashReport;
use Illuminate\Console\Command;

class PruneCrashReports extends Command
{
    protected $signature = 'ot:prune-crash-reports';

    protected $description = 'Apaga os relatórios de erro do client mais antigos que o prazo (ot.crash_reports.days)';

    public function handle(): int
    {
        $days = (int) config('ot.crash_reports.days');
        if ($days <= 0) {
            $this->info('Limpeza desligada.');

            return self::SUCCESS;
        }

        $this->info('Relatórios apagados: '.ClientCrashReport::prune($days));

        return self::SUCCESS;
    }
}
