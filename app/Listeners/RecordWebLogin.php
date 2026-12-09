<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

/** Guarda a hora do login no site, mostrada em Gerenciar Conta como "Último Login (Website)". */
class RecordWebLogin
{
    public function handle(Login $event): void
    {
        DB::table('account_web_logins')->updateOrInsert(
            ['account_id' => $event->user->getAuthIdentifier()],
            ['last_login_at' => now()],
        );
    }
}
