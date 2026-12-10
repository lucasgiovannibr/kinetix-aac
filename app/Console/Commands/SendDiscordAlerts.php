<?php

namespace App\Console\Commands;

use App\Support\DiscordAlerts;
use Illuminate\Console\Command;

class SendDiscordAlerts extends Command
{
    protected $signature = 'ot:discord-alerts';

    protected $description = 'Avisa a equipe no Discord sobre mundo fora do ar, pedido sem crédito, ticket atrasado, fraude grave e denúncias acumuladas';

    public function handle(): int
    {
        if (! DiscordAlerts::enabled()) {
            $this->warn('Sem OT_ALERTS_DISCORD_WEBHOOK: nada enviado.');

            return self::SUCCESS;
        }

        $this->info('Mensagens enviadas: '.DiscordAlerts::check());

        return self::SUCCESS;
    }
}
