<?php

namespace App\Console\Commands;

use App\Models\Poll;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class CreatePoll extends Command
{
    protected $signature = 'ot:poll
        {title : Título da enquete}
        {options* : As opções de voto (pelo menos 2)}
        {--days=7 : Por quantos dias fica aberta}
        {--start= : Início (ex.: "2026-12-20 18:00"); padrão: agora}
        {--level=0 : Level mínimo de algum personagem da conta para votar}
        {--description= : Texto explicando a enquete}';

    protected $description = 'Cria uma enquete da comunidade (/polls)';

    public function handle(): int
    {
        $options = array_values(array_filter(array_map('trim', $this->argument('options'))));
        if (count($options) < 2) {
            $this->error('Informe pelo menos 2 opções.');

            return self::FAILURE;
        }
        $start = $this->option('start') ? Carbon::parse($this->option('start'), config('app.timezone')) : now();

        $poll = Poll::create([
            'title' => mb_substr($this->argument('title'), 0, 120),
            'description' => $this->option('description'),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addDays(max(1, (int) $this->option('days'))),
            'min_level' => max(0, (int) $this->option('level')),
        ]);
        foreach ($options as $i => $text) {
            $poll->options()->create(['text' => mb_substr($text, 0, 160), 'position' => $i]);
        }

        $this->info("Enquete #{$poll->id} criada: ".route('polls.show', $poll));

        return self::SUCCESS;
    }
}
