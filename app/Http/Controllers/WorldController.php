<?php

namespace App\Http\Controllers;

use App\Support\WorldInfo;
use App\Support\Worlds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Mundos: visão geral e página do mundo com os jogadores online. */
class WorldController extends Controller
{
    public function index()
    {
        return view('pages.worlds', ['world' => $this->world()]);
    }

    public function show(Request $request, string $name)
    {
        $found = Worlds::find($name);
        abort_unless($found !== null, 404);
        $world = WorldInfo::get($found);

        $letter = strtoupper((string) $request->query('letter', ''));
        $letter = preg_match('/^[A-Z]$/', $letter) ? $letter : '';
        $sort = in_array($s = $request->query('sort'), ['name', 'level', 'vocation'], true) ? $s : 'name';
        $dir = in_array($d = $request->query('dir'), ['asc', 'desc'], true) ? $d : ($sort === 'level' ? 'desc' : 'asc');

        $players = DB::connection('canary')->table('players_online')
            ->join('players', 'players.id', '=', 'players_online.player_id')
            ->when($letter, fn ($q) => $q->where('players.name', 'like', $letter.'%'))
            ->orderBy('players.'.$sort, $dir)->orderBy('players.name')
            ->get(['players.name', 'players.level', 'players.vocation']);

        return view('pages.world', compact('world', 'players', 'letter', 'sort', 'dir'));
    }

    private function world(): array
    {
        return WorldInfo::get();
    }
}
