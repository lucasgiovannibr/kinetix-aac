<?php

namespace App\Console\Commands;

use App\Support\AccountRequirements;
use Illuminate\Console\Command;

class ExpireAccountRequirements extends Command
{
    protected $signature = 'ot:expire-requirements';

    protected $description = 'Resolve as pendências de 2FA já cumpridas e aplica a consequência das pendências vencidas (troca de nome vira namelock)';

    public function handle(): int
    {
        AccountRequirements::syncTwoFactor();
        $expired = AccountRequirements::expire();

        $this->info("Pendências vencidas agora: {$expired}");

        return self::SUCCESS;
    }
}
