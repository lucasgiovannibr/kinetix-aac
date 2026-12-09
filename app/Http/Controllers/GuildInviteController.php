<?php

namespace App\Http\Controllers;

use App\Models\CharacterDeletion;
use App\Models\GuildEvent;
use App\Support\Guilds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Convites de guilda (tabela `guild_invites` do Canary; o Char Bazaar bloqueia personagem convidado).
 * Líder e vice convidam e cancelam; o dono do personagem aceita ou recusa.
 */
class GuildInviteController extends Controller
{
    public function store(Request $request, string $name): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.invite', $guild);
        $data = $request->validate(['character_name' => ['required', 'string', 'max:30']]);

        $fail = fn (string $message) => back()->withInput()->withErrors(['character_name' => $message]);
        $player = Guilds::db()->table('players')
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim($data['character_name']))])->where('deletion', 0)
            ->first(['id', 'name']);

        if (! $player) {
            return $fail('Personagem não encontrado.');
        }
        if (CharacterDeletion::where('player_id', $player->id)->exists()) {
            return $fail("{$player->name} está agendado para exclusão.");
        }
        $memberOf = Guilds::db()->table('guild_membership')->where('player_id', $player->id)->value('guild_id');
        if ($memberOf) {
            return $fail((int) $memberOf === (int) $guild->id ? "{$player->name} já é membro da guilda." : "{$player->name} já está em outra guilda.");
        }
        if (Guilds::db()->table('guild_invites')->where('guild_id', $guild->id)->where('player_id', $player->id)->exists()) {
            return $fail("{$player->name} já foi convidado.");
        }
        if (Guilds::db()->table('character_auctions')->where('player_id', $player->id)->whereIn('status', [0, 1, 2])->exists()) {
            return $fail("{$player->name} está em leilão no Char Bazaar.");
        }

        Guilds::db()->table('guild_invites')->insert(['player_id' => $player->id, 'guild_id' => $guild->id, 'date' => time()]);
        GuildEvent::record($guild->id, 'invited', $player->name);

        return back()->with('status', "{$player->name} foi convidado para a guilda.");
    }

    public function destroy(string $name, int $player): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        Gate::authorize('guild.invite', $guild);
        $this->invite($guild->id, $player)->delete() ?: abort(404);
        GuildEvent::record($guild->id, 'invite_cancelled', Guilds::db()->table('players')->where('id', $player)->value('name'));

        return back()->with('status', 'Convite cancelado.');
    }

    public function accept(Request $request, string $name, int $player): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $character = $this->ownCharacter($request, $player);
        $this->invite($guild->id, $character->id)->exists() ?: abort(404);

        if ($error = Guilds::joinError($character)) {
            return back()->withErrors(['guild' => $error]);
        }
        Guilds::join($guild->id, $character->id);
        GuildEvent::record($guild->id, 'joined', $character->name, actor: $character->name);

        return redirect()->route('guilds.show', $guild->name)->with('status', "{$character->name} agora é membro de {$guild->name}.");
    }

    public function decline(Request $request, string $name, int $player): RedirectResponse
    {
        $guild = Guilds::findByName($name) ?? abort(404);
        $character = $this->ownCharacter($request, $player);
        $this->invite($guild->id, $character->id)->delete() ?: abort(404);
        GuildEvent::record($guild->id, 'invite_declined', $character->name, actor: $character->name);

        return back()->with('status', "Convite de {$guild->name} para {$character->name} recusado.");
    }

    private function invite(int $guildId, int $playerId)
    {
        return Guilds::db()->table('guild_invites')->where('guild_id', $guildId)->where('player_id', $playerId);
    }

    private function ownCharacter(Request $request, int $player): object
    {
        return Guilds::db()->table('players')->where('id', $player)->where('account_id', $request->user()->id)
            ->first(['id', 'name', 'deletion']) ?? abort(404);
    }
}
