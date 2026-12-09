<?php

namespace App\Http\Controllers;

use App\Support\Guilds;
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
        $wars = $this->wars(fn ($q) => $q->whereIn('status', [1, 4])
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
        $w = $this->wars(fn ($q) => $q->where('id', $war)->whereIn('status', [1, 4]))->first() ?? abort(404);
        $tz = config('app.timezone');
        $kills = Guilds::db()->table('guildwar_kills')->where('warid', $war)->orderByDesc('time')->get()
            ->each(fn ($k) => $k->when = Carbon::createFromTimestamp($k->time)->setTimezone($tz)->locale('pt_BR')->translatedFormat('j \d\e M., H:i'));

        return view('guild-wars.show', ['war' => $w, 'kills' => $kills]);
    }

    /** Guerras com contagem de kills de cada lado e o vencedor. */
    private function wars(callable $filter): Collection
    {
        $db = Guilds::db();
        $rows = $filter($db->table('guild_wars'))->orderByDesc('started')->get();
        $counts = $db->table('guildwar_kills')->whereIn('warid', $rows->pluck('id'))
            ->selectRaw('warid, killerguild, count(*) as total')->groupBy('warid', 'killerguild')->get()
            ->groupBy('warid');

        return $rows->map(function ($w) use ($counts) {
            $byGuild = ($counts[$w->id] ?? collect())->pluck('total', 'killerguild');
            $w->kills1 = (int) ($byGuild[$w->guild1] ?? 0);
            $w->kills2 = (int) ($byGuild[$w->guild2] ?? 0);
            $w->start = Carbon::createFromTimestamp($w->started)->locale('pt_BR');
            $w->end = $w->ended ? Carbon::createFromTimestamp($w->ended)->locale('pt_BR') : null;
            $w->winner = null;
            $w->byLimit = false;
            if ((int) $w->status === 4) {
                $w->byLimit = $w->frags_limit > 0 && max($w->kills1, $w->kills2) >= $w->frags_limit;
                $w->winner = $w->kills1 === $w->kills2 ? null : ($w->kills1 > $w->kills2 ? $w->name1 : $w->name2);
            }

            return $w;
        });
    }

    /** Melhores guildas: vitórias em guerras encerradas, depois kills. */
    private function ranking(): Collection
    {
        $ended = $this->wars(fn ($q) => $q->whereIn('status', [1, 4]));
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
