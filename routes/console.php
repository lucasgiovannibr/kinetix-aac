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
