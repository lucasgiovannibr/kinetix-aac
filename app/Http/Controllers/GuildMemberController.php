<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateGuildMemberRequest;
use App\Models\GuildEvent;
use App\Policies\GuildPolicy;
use App\Support\Guilds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Ações sobre membros da guilda. O Canary só lê `guild_membership` no login: personagem online vê a mudança ao relogar. */
class GuildMemberController extends Controller
{
    public function leave(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $member = Guilds::members($guild->id)
            ->where('account_id', $request->user()->id)
            ->firstWhere('id', (int) $request->input('player')) ?? abort(404);

        if ($member->rank_level >= GuildPolicy::LEADER) {
            return back()->withErrors(['guild' => 'O líder não pode sair da guilda. Passe a liderança ou dissolva a guilda.']);
        }

        Guilds::db()->table('guild_membership')->where('player_id', $member->id)->where('guild_id', $guild->id)->delete();
        GuildEvent::record($guild->id, 'left', $member->name, actor: $member->name);

        return redirect()->route('guilds.show', $guild->name)->with('status', "{$member->name} saiu de {$guild->name}.".$this->onlineNotice($member));
    }

    /**
     * Rank e título. O dono do personagem sempre pode mudar o título dele; o resto segue a GuildPolicy
     * (líder mexe em vice e membro, vice só em membro).
     */
    public function update(UpdateGuildMemberRequest $request, string $name, int $player): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $member = Guilds::members($guild->id)->firstWhere('id', $player) ?? abort(404);
        $own = (int) $member->account_id === (int) $request->user()->id;
        abort_unless($own || Gate::allows('guild.member', [$guild, $member->rank_level]), 403);

        $changes = ['nick' => trim((string) $request->validated('nick'))];
        $rankId = (int) $request->validated('rank');
        if ($rankId && $rankId !== $member->rank_id) {
            $rank = Guilds::db()->table('guild_ranks')->where('guild_id', $guild->id)->where('id', $rankId)->first() ?? abort(404);
            Gate::authorize('guild.assign-rank', [$guild, $member->rank_level, (int) $rank->level]);
            $changes['rank_id'] = $rank->id;
        }

        Guilds::db()->table('guild_membership')->where('player_id', $member->id)->update($changes);
        if (isset($rank)) {
            GuildEvent::record($guild->id, 'rank_changed', $member->name, $rank->name);
        }

        return back()->with('status', "Alterações de {$member->name} salvas.".$this->onlineNotice($member));
    }

    public function destroy(string $name, int $player): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $member = Guilds::members($guild->id)->firstWhere('id', $player) ?? abort(404);
        Gate::authorize('guild.member', [$guild, $member->rank_level]);

        Guilds::db()->table('guild_membership')->where('player_id', $member->id)->where('guild_id', $guild->id)->delete();
        GuildEvent::record($guild->id, 'kicked', $member->name);

        return back()->with('status', "{$member->name} foi expulso da guilda.".$this->onlineNotice($member));
    }

    /** O Canary só lê a guilda no login: avisa quando a mudança fica para o próximo login. */
    private function onlineNotice(object $member): string
    {
        return $member->online ? ' Como ele está online, vale no próximo login.' : '';
    }
}
