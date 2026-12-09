<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGuildRankRequest;
use App\Http\Requests\UpdateGuildRanksRequest;
use App\Models\GuildEvent;
use App\Support\Guilds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Ranks da guilda (só o líder). Os 3 originais (um por nível) não podem ser apagados; extras são de nível vice ou membro.
 * O jogo guarda os ranks em memória enquanto há membro online: nomes novos aparecem depois que todos saem do jogo.
 */
class GuildRankController extends Controller
{
    private const CACHE_NOTICE = ' Quem está online vê a mudança depois que todos os membros saírem do jogo.';

    public function update(UpdateGuildRanksRequest $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.ranks', $guild);

        $ranks = Guilds::ranks($guild->id)->keyBy('id');
        $renamed = false;
        foreach ($request->validated('names') as $id => $rankName) {
            if (isset($ranks[$id]) && $ranks[$id]->name !== $rankName) {
                Guilds::db()->table('guild_ranks')->where('id', $id)->where('guild_id', $guild->id)->update(['name' => $rankName]);
                $renamed = true;
            }
        }
        if ($renamed) {
            GuildEvent::record($guild->id, 'ranks_renamed');
        }

        return back()->with('status', 'Nomes dos ranks salvos.'.self::CACHE_NOTICE);
    }

    public function store(StoreGuildRankRequest $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.ranks', $guild);

        $ranks = Guilds::ranks($guild->id);
        $rankName = $request->validated('rank_name');
        if ($ranks->count() >= Guilds::MAX_RANKS) {
            return back()->withInput()->withErrors(['rank_name' => 'A guilda já tem o máximo de '.Guilds::MAX_RANKS.' ranks.']);
        }
        if ($ranks->contains(fn ($rank) => mb_strtolower($rank->name) === mb_strtolower($rankName))) {
            return back()->withInput()->withErrors(['rank_name' => 'Já existe um rank com este nome.']);
        }

        Guilds::db()->table('guild_ranks')->insert(['guild_id' => $guild->id, 'name' => $rankName, 'level' => (int) $request->validated('rank_level')]);

        GuildEvent::record($guild->id, 'rank_created', detail: $rankName);

        return back()->with('status', "Rank {$rankName} criado.".self::CACHE_NOTICE);
    }

    public function destroy(string $name, int $rank): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.ranks', $guild);

        $target = Guilds::ranks($guild->id)->firstWhere('id', $rank) ?? abort(404);
        if ($target->original) {
            return back()->withErrors(['rank' => 'Os ranks originais da guilda não podem ser apagados.'], 'ranks');
        }
        if ($target->members > 0) {
            return back()->withErrors(['rank' => "Mova os membros do rank {$target->name} antes de apagá-lo."], 'ranks');
        }

        Guilds::db()->table('guild_ranks')->where('id', $target->id)->delete();
        GuildEvent::record($guild->id, 'rank_deleted', detail: $target->name);

        return back()->with('status', "Rank {$target->name} apagado.");
    }
}
