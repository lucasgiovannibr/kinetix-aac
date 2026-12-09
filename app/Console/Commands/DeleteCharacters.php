<?php

namespace App\Console\Commands;

use App\Models\AccountDeletion;
use App\Models\CharacterDeletion;
use Illuminate\Console\Command;

class DeleteCharacters extends Command
{
    protected $signature = 'ot:delete-characters';

    protected $description = 'Conclui as exclusões de personagens e de contas cujo prazo já venceu';

    public function handle(): int
    {
        $this->info('Personagens excluídos: '.CharacterDeletion::processDue());
        $this->info('Contas excluídas: '.AccountDeletion::processDue());

        return self::SUCCESS;
    }
}
