<?php

namespace App\Console\Commands;

use App\Models\GameCode;
use Illuminate\Console\Command;

class MakeGameCode extends Command
{
    protected $signature = 'ot:game-code
        {--days=0 : Dias de VIP}
        {--coins=0 : Coins}
        {--count=1 : Quantos códigos criar}
        {--uses=1 : Quantas contas podem usar cada código}
        {--expires= : Data limite (Y-m-d)}
        {--note= : Anotação interna}
        {--list : Lista os códigos existentes}';

    protected $description = 'Cria Game Codes que dão dias de VIP e/ou Coins';

    public function handle(): int
    {
        if ($this->option('list')) {
            $this->table(['Código', 'Prêmio', 'Usos', 'Expira', 'Nota'], GameCode::latest()->get()->map(fn ($c) => [
                $c->code, $c->describe(), "{$c->uses}/{$c->max_uses}", $c->expires_at?->format('d/m/Y') ?? '—', $c->note,
            ]));

            return self::SUCCESS;
        }

        $days = (int) $this->option('days');
        $coins = (int) $this->option('coins');
        if ($days <= 0 && $coins <= 0) {
            $this->error('Informe --days e/ou --coins.');

            return self::FAILURE;
        }

        for ($i = 0; $i < max(1, (int) $this->option('count')); $i++) {
            $code = GameCode::create([
                'code' => GameCode::newCode(), 'vip_days' => max(0, $days), 'coins' => max(0, $coins),
                'max_uses' => max(1, (int) $this->option('uses')),
                'expires_at' => $this->option('expires') ? now()->parse($this->option('expires'))->endOfDay() : null,
                'note' => $this->option('note'),
            ]);
            $this->line($code->code);
        }

        return self::SUCCESS;
    }
}
