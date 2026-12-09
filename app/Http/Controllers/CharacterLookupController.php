<?php

namespace App\Http\Controllers;

use App\Models\Canary\Account;
use App\Models\Canary\Player;
use App\Models\Canary\PlayerOnline;
use App\Models\CharacterOption;
use App\Support\AccountBadges;
use App\Support\CanaryData;
use App\Support\CanaryKv;
use App\Support\DisplayedAchievements;
use App\Support\Loyalty;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Página pública de personagem (/characters?name=…), como a "Character View" do original. */
class CharacterLookupController extends Controller
{
    public function show(Request $request)
    {
        $name = trim(mb_substr((string) $request->query('name', ''), 0, 30));
        if ($name === '') {
            return view('characters.show', ['name' => '', 'character' => null]);
        }

        $player = Player::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
            ->where('deletion', 0)
            ->whereNotIn('name', (array) config('ot.highscores.hidden_names', []))
            ->first();
        if (! $player) {
            return view('characters.show', ['name' => $name, 'character' => null]);
        }

        $db = DB::connection('canary');
        $account = Account::find($player->account_id);

        $guild = $db->table('guild_membership')
            ->join('guilds', 'guilds.id', '=', 'guild_membership.guild_id')
            ->join('guild_ranks', 'guild_ranks.id', '=', 'guild_membership.rank_id')
            ->where('guild_membership.player_id', $player->id)
            ->first(['guilds.name as guild', 'guild_ranks.name as rank', 'guild_membership.nick']);

        $house = $db->table('houses')->where('owner', $player->id)->value('name');
        $town = $db->table('towns')->where('id', $player->town_id)->value('name');

        $deaths = $db->table('player_deaths')->where('player_id', $player->id)
            ->orderByDesc('time')->limit(10)->get();

        // Outros personagens da conta: sem os ocultos (como no tibia.com), excluídos, modelos e da equipe.
        $hidden = CharacterOption::where('account_id', $player->account_id)->where('hidden', true)->pluck('player_id')->all();
        $others = Player::where('account_id', $player->account_id)->where('deletion', 0)
            ->where(fn ($q) => $q->where(fn ($q) => $q->whereNotIn('id', $hidden)
                ->whereNotIn('name', (array) config('ot.highscores.hidden_names', []))
                ->where('group_id', '<', (int) config('ot.highscores.max_group_id', 4)))
                ->orWhere('id', $player->id))
            ->orderByDesc('level')->orderBy('name')->get();
        $online = PlayerOnline::whereIn('player_id', $others->pluck('id'))->pluck('player_id')->all();

        $vip = $account && ($account->premdays > 0 || $account->lastday > time());

        // Título escolhido no jogo (kv titles.current-title = id), no nome do sexo do personagem.
        $titleId = (int) CanaryKv::get("player.{$player->id}.titles.current-title");
        $titleNames = CanaryData::titles()[$titleId] ?? null;
        $title = $titleNames ? $titleNames[(int) $player->sex === 0 ? 'female' : 'male'] : null;

        // Conquistas exibidas: as escolhidas pelo dono que a conta ainda tem. "Ocultar conta" esconde os dados da conta.
        $option = CharacterOption::find($player->id);
        $displayedAchievements = DisplayedAchievements::shown((array) ($option?->displayed_achievements ?? []), (int) $player->account_id);
        $hideAccount = (bool) $option?->hide_account;

        return view('characters.show', [
            'name' => $player->name,
            'character' => $player,
            'account' => $account,
            'vip' => $vip,
            'title' => $title,
            'displayedAchievements' => $displayedAchievements,
            'hideAccount' => $hideAccount,
            'achievementPoints' => (int) CanaryKv::get("player.{$player->id}.achievements.points"),
            'loyaltyTitle' => $account ? Loyalty::status(Loyalty::points($account))['title'] : null,
            'accountBadges' => $account ? array_map(fn ($id) => AccountBadges::BADGES[$id], AccountBadges::visible($account)) : [],
            'guild' => $guild,
            'house' => $house,
            'town' => $town,
            'deaths' => $deaths,
            'others' => $others,
            'online' => $online,
            'date' => fn ($ts) => Carbon::createFromTimestamp($ts)->setTimezone(config('app.timezone'))
                ->locale('pt_BR')->translatedFormat('j \d\e M. \d\e Y, H:i'),
        ]);
    }
}
