<?php

namespace App\Console\Commands;

use App\Models\TwitchPartnerApplication;
use Illuminate\Console\Command;

class TwitchPartner extends Command
{
    protected $signature = 'ot:twitch-partner
        {channel? : Canal da Twitch (login) a aprovar ou recusar; vazio lista as inscrições pendentes}
        {--reject : Recusa em vez de aprovar}
        {--note= : Mensagem mostrada ao streamer}';

    protected $description = 'Lista, aprova ou recusa inscrições no programa de parceiros da Twitch';

    public function handle(): int
    {
        if (! $channel = $this->argument('channel')) {
            $rows = TwitchPartnerApplication::where('status', 'pending')->oldest()->get();
            $this->table(['Canal', 'Conta', 'Enviada'], $rows->map(fn ($a) => [$a->channel, $a->account_id, $a->created_at->format('d/m/Y H:i')]));

            return self::SUCCESS;
        }

        $app = TwitchPartnerApplication::whereRaw('LOWER(channel) = ?', [mb_strtolower($channel)])->first();
        if (! $app) {
            $this->error("Nenhuma inscrição do canal {$channel}.");

            return self::FAILURE;
        }
        $app->update(['status' => $this->option('reject') ? 'rejected' : 'approved', 'note' => $this->option('note'), 'decided_by' => null, 'decided_at' => now()]);
        $this->info("{$app->channel}: ".TwitchPartnerApplication::STATUSES[$app->status]);

        return self::SUCCESS;
    }
}
