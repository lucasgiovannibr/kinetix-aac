<?php

namespace App\Models;

use App\Models\Canary\PlayerOnline;
use App\Support\Guilds;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AccountDeletion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['delete_at' => 'datetime'];
    }

    /**
     * Conclui as exclusões vencidas. As linhas do Canary não são apagadas (outras tabelas dependem delas):
     * os personagens são excluídos como na exclusão de personagem e a conta fica anônima e sem acesso.
     */
    public static function processDue(): int
    {
        $done = 0;
        $canary = DB::connection('canary');
        foreach (static::where('delete_at', '<=', now())->get() as $row) {
            $playerIds = $canary->table('players')->where('account_id', $row->account_id)->pluck('id');
            if (PlayerOnline::whereIn('player_id', $playerIds)->exists() || Guilds::ledBy($playerIds)) {
                continue; // tenta de novo quando ninguém da conta estiver online nem liderar guilda (a guilda seria apagada junto)
            }

            $canary->transaction(function () use ($canary, $row) {
                $canary->table('players')->where('account_id', $row->account_id)->where('deletion', 0)->update(['deletion' => time()]);
                $canary->table('accounts')->where('id', $row->account_id)->update([
                    'name' => 'deleted'.$row->account_id,
                    'email' => 'deleted'.$row->account_id.'@deleted.invalid',
                    'password' => sha1(Str::random(64)),
                ]);
            });

            CharacterOption::whereIn('player_id', $playerIds)->delete();
            CharacterDeletion::where('account_id', $row->account_id)->delete();
            foreach (['account_connections', 'account_temp_passwords', 'account_badge_hidden'] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->where('account_id', $row->account_id)->delete();
                }
            }
            // Os detalhes podem ter o e-mail antigo; os IPs saem no prazo normal (ot.account_events.days).
            AccountEvent::where('account_id', $row->account_id)->update(['detail' => null]);
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $row->account_id)->delete();
            }
            $row->delete();
            $done++;
        }

        return $done;
    }
}
