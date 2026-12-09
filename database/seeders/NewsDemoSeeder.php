<?php

namespace Database\Seeders;

use App\Models\News;
use Illuminate\Database\Seeder;

/**
 * Conteúdo de demonstração para conferir o layout (php artisan db:seed --class=NewsDemoSeeder).
 * Textos genéricos: troque pelas notícias reais do seu servidor.
 */
class NewsDemoSeeder extends Seeder
{
    public function run(): void
    {
        $name = config('ot.name');

        $tickers = [
            ['updates', '2026-12-05', '[Test Server]', 'Neste domingo, <strong>06/12, às 14h00 (horário de Brasília)</strong>, <strong>toda </strong>a comunidade terá acesso exclusivo ao Test Server para conhecer em primeira mão o novo <strong>Sistema de Instância</strong>, além das features do grande lançamento de 10/12. Envie erros, dúvidas e sugestões pelo sistema de <a href="#"><strong>tickets</strong></a>.'],
            ['events', '2026-11-30', '[Novos Sistemas]', 'Uma nova fase começa em <strong>01/12</strong>! Chegam o novo sistema de <strong>Plus Account &amp; VIP Account</strong>, a nova<strong> Live Store</strong> e a<strong> Daily Reward </strong>reformulada. Aproveite os novos benefícios!'],
            ['community', '2026-11-27', '[Black Friday]', 'A Black Friday foi estendida até <strong>30/11, às 23h59</strong> (horário de Brasília) para acompanhar a chegada do <strong>parcelamento em até 12x</strong> na compra de Coins. <a href="/shop"><strong><u>Clique aqui</u></strong></a> e aproveite a última edição com estes valores!'],
            ['updates', '2026-11-19', '[Mundos Unidos]', 'A votação sobre o futuro dos mundos foi <strong>encerrada</strong>, e os três serão unidos em dois novos mundos. No dia 26/11, os personagens serão redistribuídos e cada jogador receberá uma <strong>transferência gratuita</strong>, válida por 72 horas.'],
            ['guides', '2026-11-11', '[Evento Anual]', 'O evento anual chegou pela primeira vez e já está disponível em todos os mundos! Acenda os basins espalhados pelo mundo e conquiste <strong>recompensas exclusivas</strong>. Reúna seus amigos e participe!'],
        ];

        foreach ($tickers as [$category, $date, $title, $summary]) {
            News::updateOrCreate(
                ['type' => 'ticker', 'title' => $title],
                ['category' => $category, 'summary' => $summary, 'published_at' => $date.' 12:00:00'],
            );
        }

        News::updateOrCreate(
            ['slug' => 'live-store-ativa'],
            [
                'type' => 'article',
                'category' => 'updates',
                'title' => 'Live Store ativa!',
                'body' => str_replace('{{SERVER}}', e($name), file_get_contents(__DIR__.'/data/live-store.html')),
                'published_at' => '2026-12-04 12:00:00',
            ],
        );

        News::updateOrCreate(
            ['slug' => 'bem-vindo'],
            [
                'type' => 'article',
                'category' => 'community',
                'title' => "Bem-vindo ao {$name}!",
                'body' => '<p>Esta é uma notícia de exemplo. Edite ou apague-a pela tabela <code>news</code>.</p><p>O corpo aceita HTML: <strong>negrito</strong>, links, imagens e listas.</p>',
                'published_at' => '2026-11-01 12:00:00',
            ],
        );
    }
}
