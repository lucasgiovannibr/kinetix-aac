<?php

namespace App\Http\Controllers;

use App\Support\Guilds;
use App\Support\GuildWars;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Guerras de guilda (guild_wars / guildwar_kills do Canary).
 * status: 0 convite, 1 ativa, 2 recusada, 3 cancelada, 4 encerrada.
 */
class GuildWarController extends Controller
{
    public function index(Request $request)
    {
        $guild = (int) $request->query('guild', 0);
        $wars = GuildWars::list(fn ($q) => $q->whereIn('status', [1, 4])
            ->when($guild, fn ($q) => $q->where(fn ($q) => $q->where('guild1', $guild)->orWhere('guild2', $guild))));

        return view('guild-wars.index', [
            'active' => $wars->where('status', 1)->values(),
            'history' => $wars->where('status', 4)->take(30)->values(),
            'top' => $this->ranking(),
            'guild' => $guild,
            'guildName' => $guild ? Guilds::db()->table('guilds')->where('id', $guild)->value('name') : null,
        ]);
    }

    public function show(int $war)
    {
        $w = GuildWars::list(fn ($q) => $q->where('id', $war)->whereIn('status', [1, 4]))->first() ?? abort(404);
        $tz = config('app.timezone');
        $kills = Guilds::db()->table('guildwar_kills')->where('warid', $war)->orderByDesc('time')->get()
            ->each(fn ($k) => $k->when = Carbon::createFromTimestamp($k->time)->setTimezone($tz)->locale('pt_BR')->translatedFormat('j \d\e M., H:i'));

        return view('guild-wars.show', ['war' => $w, 'kills' => $kills]);
    }

    /** Melhores guildas: vitórias em guerras encerradas, depois kills. */
    private function ranking(): Collection
    {
        $ended = GuildWars::list(fn ($q) => $q->whereIn('status', [1, 4]));
        $score = [];
        foreach ($ended as $w) {
            foreach ([[$w->name1, $w->kills1], [$w->name2, $w->kills2]] as [$name, $kills]) {
                $score[$name] ??= ['name' => $name, 'wins' => 0, 'kills' => 0];
                $score[$name]['kills'] += $kills;
            }
            if ($w->winner) {
                $score[$w->winner]['wins']++;
            }
        }

        return collect($score)->sortBy([['wins', 'desc'], ['kills', 'desc'], ['name', 'asc']])->take(5)->values();
    }
}
