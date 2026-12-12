<?php

namespace App\Listeners;

use App\Models\AccountEvent;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\DB;

/** Guarda a hora do login no site ("Último Login (Website)" em Gerenciar Conta) e o acesso no histórico da conta. */
class RecordWebLogin
{
    public function handle(Login $event): void
    {
        DB::table('account_web_logins')->updateOrInsert(
            ['account_id' => $event->user->getAuthIdentifier()],
            ['last_login_at' => now()],
        );
        AccountEvent::record((int) $event->user->getAuthIdentifier(), 'login');
    }
}
