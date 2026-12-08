<?php

namespace App\Console\Commands;

use App\Models\News;
use Illuminate\Console\Command;

class ImportHints extends Command
{
    protected $signature = 'hints:import {file? : JSON com title, summary e image (padrão: database/data/hints.json)}';

    protected $description = 'Grava na tabela news as dicas da tela de login do client (type = hint)';

    public function handle(): int
    {
        $file = $this->argument('file') ?: database_path('data/hints.json');
        $items = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($items)) {
            $this->error("Arquivo de dicas inválido: {$file}");

            return self::FAILURE;
        }

        $created = 0;
        foreach ($items as $item) {
            // rodar de novo não duplica nem mexe no que foi editado (imagem, período)
            $hint = News::firstOrCreate(
                ['type' => 'hint', 'title' => $item['title'], 'summary' => $item['summary']],
                ['image' => $item['image'] ?? null, 'published_at' => now()],
            );
            $created += $hint->wasRecentlyCreated ? 1 : 0;
        }

        $this->info("{$created} dicas importadas, ".(count($items) - $created).' já existiam.');

        return self::SUCCESS;
    }
}
