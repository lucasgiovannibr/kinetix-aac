<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Loja: credita VIP de pedidos pagos assim que a conta sai do jogo (rode `php artisan schedule:work` ou o cron do Laravel).
Schedule::command('ot:shop-credit')->everyMinute()->withoutOverlapping();
Schedule::command('ot:delete-characters')->everyFiveMinutes()->withoutOverlapping();
// Suporte: fecha tickets respondidos que ficaram sem retorno do jogador (prazo em ot.tickets.auto_close_days).
Schedule::command('ot:close-idle-tickets')->hourly()->withoutOverlapping();
Schedule::command('ot:import-server-reports')->everyMinute()->withoutOverlapping();
// Pendências na conta: troca de nome não feita no prazo vira namelock no Canary.
Schedule::command('ot:expire-requirements')->everyFiveMinutes()->withoutOverlapping();
// Antifraude: regras que olham pedidos, transferências, ajustes da equipe e lances no Bazaar.
Schedule::command('ot:detect-fraud')->everyFifteenMinutes()->withoutOverlapping();
// Saúde dos mundos: online e se o servidor responde, para os gráficos e as quedas no painel.
Schedule::command('ot:snapshot-worlds')->everyFiveMinutes()->withoutOverlapping();
// Alertas da equipe no Discord (depois do retrato, para já ver o mundo que caiu).
Schedule::command('ot:discord-alerts')->everyFiveMinutes()->withoutOverlapping();
// Histórico das contas: acessos e IPs antigos (prazo em ot.account_events.days).
Schedule::command('ot:prune-account-events')->dailyAt('04:30')->withoutOverlapping();
// Relatórios de erro do client: apaga os antigos (prazo em ot.crash_reports.days).
Schedule::command('ot:prune-crash-reports')->dailyAt('04:40')->withoutOverlapping();
// Itens: cópia de quem jogou na última hora (prazo em ot.item_backups.days) e conferência das devoluções da equipe.
Schedule::command('ot:backup-items')->hourly()->withoutOverlapping();
Schedule::command('ot:check-item-restores')->everyMinute()->withoutOverlapping();
