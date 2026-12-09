<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

/**
 * Estatísticas de Kills: jogadores mortos por cada criatura no último dia e na última semana.
 * O Canary não registra com data as criaturas mortas por jogadores, então só esse lado aparece.
 */
class KillStatsController extends Controller
{
    public function index()
    {
        $now = time();
        $rows = DB::connection('canary')->table('player_deaths')
            ->where('time', '>=', $now - 7 * 86400)
            ->selectRaw('CASE WHEN is_player = 1 THEN ? ELSE LOWER(killed_by) END as race', ['players'])
            ->selectRaw('SUM(CASE WHEN time >= ? THEN 1 ELSE 0 END) as day', [$now - 86400])
            ->selectRaw('COUNT(*) as week')
            ->groupBy('race')->get();

        $players = $rows->firstWhere('race', 'players');
        $creatures = $rows->reject(fn ($r) => $r->race === 'players')
            ->sortBy('race')->values()
            ->each(fn ($r) => $r->race = ucwords($r->race));

        return view('pages.killstats', [
            'players' => $players,
            'creatures' => $creatures,
            'totalDay' => (int) $rows->sum('day'),
            'totalWeek' => (int) $rows->sum('week'),
        ]);
    }
}
