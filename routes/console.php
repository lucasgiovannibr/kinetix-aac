<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Loja: credita VIP de pedidos pagos assim que a conta sai do jogo (rode `php artisan schedule:work` ou o cron do Laravel).
\Illuminate\Support\Facades\Schedule::command('ot:shop-credit')->everyMinute()->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('ot:delete-characters')->everyFiveMinutes()->withoutOverlapping();
