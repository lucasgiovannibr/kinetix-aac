<?php

namespace Database\Seeders;

use App\Models\Changelog;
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

        $releases = [
            ['client', 'v1.002', 1, ['A janela de configurações agora lembra a última aba aberta.', 'Corrigimos a contagem de tempo das poções na barra de ações.', 'O minimapa passa a mostrar os marcadores de quest com cores diferentes.']],
            ['server', 'v1.3', 1, ['Novo evento de inverno com bônus de experiência nos fins de semana.', 'Ajustamos o respawn de algumas áreas de caça de nível alto.', 'O boss diário agora pode ser enfrentado em grupo de até 5 jogadores.', 'Corrigido o bônus de loot que não era aplicado após o server save.', 'Diversos erros de mapa foram corrigidos.', 'Melhoramos o equilíbrio de dano entre as vocações no PvP.', 'As tarefas diárias passam a dar recompensas melhores.']],
            ['server', 'v1.2', 8, ['Reduzimos o tempo de espera para trocar de mundo.', 'Corrigido o achievement que não era concedido ao completar a quest inicial.']],
            ['client', 'v1.001', 15, ['Primeira versão do cliente próprio do servidor.', 'Suporte a temas claro e escuro.']],
            ['server', 'v1.1', 15, ['Abertura oficial do servidor.']],
        ];

        foreach ($releases as [$type, $version, $daysAgo, $changes]) {
            Changelog::create(['type' => $type, 'version' => $version, 'entries' => implode("\n", $changes), 'published_at' => now()->subDays($daysAgo)]);
        }
    }
}
