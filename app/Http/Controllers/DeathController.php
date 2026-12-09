<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Últimas Mortes (player_deaths do Canary), com filtros de guilda, nível e tipo. */
class DeathController extends Controller
{
    public function index(Request $request)
    {
        $db = DB::connection('canary');
        $guild = (int) $request->query('guild', 0);
        $minLevel = max(0, (int) $request->query('level', 0));
        $type = in_array($t = $request->query('type'), ['pvp', 'pve'], true) ? $t : '';

        $deaths = $db->table('player_deaths')
            ->join('players', 'players.id', '=', 'player_deaths.player_id')
            ->where('players.deletion', 0)
            ->when($guild, fn ($q) => $q->join('guild_membership', 'guild_membership.player_id', '=', 'players.id')->where('guild_membership.guild_id', $guild))
            ->when($minLevel, fn ($q) => $q->where('player_deaths.level', '>=', $minLevel))
            ->when($type === 'pvp', fn ($q) => $q->where(fn ($q) => $q->where('player_deaths.is_player', 1)->orWhere('player_deaths.mostdamage_is_player', 1)))
            ->when($type === 'pve', fn ($q) => $q->where('player_deaths.is_player', 0)->where('player_deaths.mostdamage_is_player', 0))
            ->orderByDesc('player_deaths.time')
            ->select('players.name', 'player_deaths.*')
            ->paginate(50)->withQueryString();

        return view('deaths.index', [
            'deaths' => $deaths,
            'guilds' => $db->table('guilds')->orderBy('name')->pluck('name', 'id'),
            'guild' => $guild,
            'minLevel' => $minLevel,
            'type' => $type,
        ]);
    }
}
