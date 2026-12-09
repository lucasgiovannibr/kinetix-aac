<?php

namespace App\Http\Controllers;

use App\Models\CharacterOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Banimentos ativos (account_bans). Mostra o personagem principal (maior nível visível) de cada conta. */
class BanController extends Controller
{
    public function index()
    {
        $db = DB::connection('canary');
        $now = time();
        $active = $db->table('account_bans')->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now));

        $bans = (clone $active)->orderByDesc('banned_at')->paginate(50);
        $hidden = CharacterOption::where('hidden', true)->pluck('player_id')->all();

        $bans->getCollection()->transform(function ($b) use ($db, $hidden) {
            $b->name = $db->table('players')->where('account_id', $b->account_id)->where('deletion', 0)
                ->whereNotIn('id', $hidden)->orderByDesc('level')->value('name');
            $b->permanent = $b->expires_at <= 0;

            return $b;
        });

        return view('pages.bans', [
            'bans' => $bans,
            'total' => $bans->total(),
            'updated' => Carbon::now()->setTimezone(config('app.timezone')),
        ]);
    }
}
