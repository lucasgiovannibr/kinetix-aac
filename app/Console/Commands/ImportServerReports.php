<?php

namespace App\Console\Commands;

use App\Support\ServerReports;
use Illuminate\Console\Command;

class ImportServerReports extends Command
{
    protected $signature = 'ot:import-server-reports';

    protected $description = 'Transforma as denúncias (Ctrl+R) e os relatórios de bug feitos no jogo em tickets';

    public function handle(): int
    {
        $this->info(ServerReports::import().' ticket(s) criado(s).');

        return self::SUCCESS;
    }
}
