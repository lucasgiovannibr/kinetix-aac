<?php

namespace App\Http\Controllers;

use App\Models\CharacterDeletion;
use App\Models\GuildEvent;
use App\Policies\GuildPolicy;
use App\Support\Guilds;
use App\Support\GuildWars;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Passar a liderança e dissolver a guilda (só o líder, com a senha da conta). Erros vão para o bag `leadership`. */
class GuildLeadershipController extends Controller
{
    public function transfer(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.leadership', $guild);
        $data = $request->validateWithBag('leadership', [
            'player' => ['required', 'integer'],
            'password' => ['required', 'string'],
        ]);
        $fail = fn (string $message) => back()->withErrors(['leadership' => $message], 'leadership');

        if (! $request->user()->checkPassword($data['password'])) {
            return $fail('Senha incorreta.');
        }
        $members = Guilds::members($guild->id);
        $heir = $members->firstWhere('id', (int) $data['player']);
        if (! $heir || $heir->rank_level !== GuildPolicy::VICE) {
            return $fail('Escolha um vice-líder da guilda. Promova o personagem a vice antes, se precisar.');
        }
        if (CharacterDeletion::where('player_id', $heir->id)->exists()) {
            return $fail("{$heir->name} está agendado para exclusão e não pode liderar a guilda.");
        }

        $oldLeader = Guilds::db()->table('players')->where('id', $guild->ownerid)->value('name');
        Guilds::transferLeadership($guild, $heir->id);
        GuildEvent::record($guild->id, 'leadership', $heir->name, actor: $oldLeader);
        $online = $heir->online || ($members->firstWhere('id', (int) $guild->ownerid)?->online ?? false);

        return redirect()->route('guilds.show', $guild->name)->with('status', "{$heir->name} agora é o líder de {$guild->name}."
            .($online ? ' Para quem está online, o novo rank vale no próximo login.' : ''));
    }

    public function dissolve(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.leadership', $guild);
        $data = $request->validateWithBag('leadership', ['password' => ['required', 'string']]);
        $fail = fn (string $message) => back()->withErrors(['leadership' => $message], 'leadership');

        if (! $request->user()->checkPassword($data['password'])) {
            return $fail('Senha incorreta.');
        }
        if (GuildWars::hasOpenWarsFor($guild->id)) {
            return $fail('A guilda tem guerra ativa ou convite de guerra pendente. Termine, cancele ou recuse antes de dissolver.');
        }
        if (Guilds::members($guild->id)->contains('online', true)) {
            return $fail('Todos os membros precisam estar fora do jogo para dissolver a guilda.');
        }

        Guilds::dissolve($guild);

        return redirect()->route('guilds')->with('status', "A guilda {$guild->name} foi dissolvida.");
    }
}
