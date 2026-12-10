<?php

namespace App\Console\Commands;

use App\Support\WorldHealth;
use Illuminate\Console\Command;

class SnapshotWorlds extends Command
{
    protected $signature = 'ot:snapshot-worlds';

    protected $description = 'Salva o online e se cada mundo está no ar (histórico e quedas no painel) e apaga retratos antigos';

    public function handle(): int
    {
        foreach (WorldHealth::record() as $snapshot) {
            $this->line("Mundo #{$snapshot->world_id}: ".($snapshot->up ? "no ar, {$snapshot->online} online" : 'fora do ar'));
        }

        return self::SUCCESS;
    }
}
