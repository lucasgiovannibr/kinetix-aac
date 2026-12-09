<?php

namespace App\Http\Controllers;

use App\Support\WorldInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Mundos: visão geral e página do mundo com os jogadores online. O servidor tem um único mundo. */
class WorldController extends Controller
{
    public function index()
    {
        return view('pages.worlds', ['world' => $this->world()]);
    }

    public function show(Request $request, string $name)
    {
        $world = $this->world();
        abort_unless(mb_strtolower($name) === mb_strtolower($world['name']), 404);

        $letter = strtoupper((string) $request->query('letter', ''));
        $letter = preg_match('/^[A-Z]$/', $letter) ? $letter : '';
        $sort = in_array($s = $request->query('sort'), ['name', 'level', 'vocation'], true) ? $s : 'name';

        $players = DB::connection('canary')->table('players_online')
            ->join('players', 'players.id', '=', 'players_online.player_id')
            ->when($letter, fn ($q) => $q->where('players.name', 'like', $letter.'%'))
            ->orderBy('players.'.$sort, $sort === 'level' ? 'desc' : 'asc')->orderBy('players.name')
            ->get(['players.name', 'players.level', 'players.vocation']);

        return view('pages.world', compact('world', 'players', 'letter', 'sort'));
    }

    private function world(): array
    {
        return WorldInfo::get();
    }
}
