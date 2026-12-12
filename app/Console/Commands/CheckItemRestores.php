<?php

namespace App\Console\Commands;

use App\Support\ItemBackup;
use Illuminate\Console\Command;

class CheckItemRestores extends Command
{
    protected $signature = 'ot:check-item-restores';

    protected $description = 'Confere se os itens devolvidos pela equipe chegaram ao personagem';

    public function handle(): int
    {
        ItemBackup::checkWaiting();

        return self::SUCCESS;
    }
}
