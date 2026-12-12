<?php

namespace App\Console\Commands;

use App\Support\ItemBackup;
use Illuminate\Console\Command;

class BackupItems extends Command
{
    protected $signature = 'ot:backup-items';

    protected $description = 'Copia os itens dos personagens que jogaram desde a última cópia e apaga as cópias antigas (ot.item_backups.days)';

    public function handle(): int
    {
        $days = (int) config('ot.item_backups.days');
        if ($days <= 0) {
            $this->info('Cópias de itens desligadas.');

            return self::SUCCESS;
        }

        $this->info('Cópias criadas: '.ItemBackup::captureActive());
        $this->info('Cópias antigas apagadas: '.ItemBackup::prune($days));

        return self::SUCCESS;
    }
}
