<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Conteúdo de exemplo (texto próprio) para visualizar o layout.
        $tickers = [
            ['Evento de Inverno', 'O evento sazonal começa neste fim de semana em todos os mundos, com bônus de experiência e recompensas exclusivas.', 3],
            ['Fim da Season', 'A season atual será encerrada no próximo server save. Resgate suas recompensas antes do reset.', 8],
            ['Votação de Merge', 'Jogadores acima do nível 400 já podem votar sobre o futuro dos mundos menos populados.', 14],
            ['Manutenção Programada', 'Durante o server save haverá manutenção de cerca de 2 horas para aplicar novos sistemas.', 20],
        ];

        foreach ($tickers as [$title, $summary, $daysAgo]) {
            News::create([
                'type' => 'ticker',
                'title' => $title,
                'summary' => $summary,
                'published_at' => now()->subDays($daysAgo),
            ]);
        }

        News::create([
            'type' => 'article',
            'title' => 'Bem-vindo ao novo site!',
            'summary' => 'Conheça o novo portal do servidor.',
            'body' => "Estamos lançando o novo site oficial do servidor, construído do zero.\n\nAqui você poderá criar sua conta, acompanhar rankings, guildas, mortes recentes e todas as novidades.\n\nAtenciosamente, equipe do servidor.",
            'published_at' => now()->subDay(),
        ]);
    }
}
