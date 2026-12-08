<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;

/**
 * Exemplos de dicas da tela de login do client (hints.json).
 * O título vira o título da janela. `image` aceita um endereço http ou um caminho dentro de public/.
 *
 *   php artisan db:seed --class=HintSeeder
 */
class HintSeeder extends Seeder
{
    public function run(): void
    {
        $summaries = [
            'Crie sua conta no site, escolha seu personagem e comece a jogar.',
            'A criatura e o boss do dia rendem mais. Veja quais são no painel ao lado.',
        ];

        foreach ($summaries as $summary) {
            News::firstOrCreate(
                ['type' => 'hint', 'title' => 'Random Hint', 'summary' => $summary],
                ['published_at' => now()],
            );
        }
    }
}
