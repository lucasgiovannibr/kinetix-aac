<?php

namespace App\Console\Commands;

use App\Support\FraudDetector;
use Illuminate\Console\Command;

class DetectFraud extends Command
{
    protected $signature = 'ot:detect-fraud';

    protected $description = 'Roda as regras do antifraude e cria alertas novos no painel (/admin/fraud)';

    public function handle(): int
    {
        $counts = FraudDetector::run();
        $this->info('Alertas novos: '.array_sum($counts));

        return self::SUCCESS;
    }
}
