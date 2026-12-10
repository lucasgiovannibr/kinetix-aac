<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletion;
use App\Models\Canary\Account;
use App\Models\Canary\PlayerOnline;
use App\Models\CharacterDeletion;
use App\Models\CharacterOption;
use App\Models\Ticket;
use App\Support\AccountBadges;
use App\Support\CanaryKv;
use App\Support\Guilds;
use App\Support\Loyalty;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $players = $account->players()->where('deletion', 0)->orderBy('name')->get();
        CharacterOption::ensureMain($account->id, $players->pluck('id')->all());
        $online = PlayerOnline::whereIn('player_id', $players->pluck('id'))->pluck('player_id')->all();
        $options = CharacterOption::whereIn('player_id', $players->pluck('id'))->get()->keyBy('player_id');

        $reports = Ticket::ownedBy($account->id)->where('category', 'report')->latest()->limit(5)->get();
        $openTickets = Ticket::ownedBy($account->id)->where('status', '!=', 'closed')->count();

        $deletions = CharacterDeletion::where('account_id', $account->id)->get()->keyBy('player_id');

        return view('account.show', compact('account', 'players', 'online', 'options', 'reports', 'openTickets', 'deletions') + ['vip' => $this->vip($account), 'loyalty' => Loyalty::points($account), 'guildInvites' => Guilds::invitesForAccount($account->id)]);
    }

    /** Gerenciar Conta: dados da conta e troca de senha. */
    public function manage(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        // Banimentos atuais e antigos da conta (tabelas do Canary).
        $db = DB::connection('canary');
        $active = $db->table('account_bans')->where('account_id', $account->id)
            ->get(['reason', 'banned_at', 'expires_at as ends_at'])->each(fn ($b) => $b->active = true);
        $past = $db->table('account_ban_history')->where('account_id', $account->id)
            ->get(['reason', 'banned_at', 'expired_at as ends_at'])->each(fn ($b) => $b->active = false);
        $punishments = $active->concat($past)->sortByDesc('banned_at')->values();

        $profile = DB::table('account_profiles')->where('account_id', $account->id)->first();

        return view('account.manage', [
            'nextEdit' => AccountProfileController::nextEdit($profile),
            'account' => $account, 'vip' => $this->vip($account), 'punishments' => $punishments,
            'loyalty' => Loyalty::points($account),
            'badges' => AccountBadges::visible($account),
            'deletion' => AccountDeletion::where('account_id', $account->id)->first(),
            'twofa' => TwoFactor::method($account->id),
            'hasRecoveryKey' => DB::table('account_recovery_keys')->where('account_id', $account->id)->whereNull('used_at')->exists(),
            'profile' => $profile,
            'lastWebLogin' => DB::table('account_web_logins')->where('account_id', $account->id)->value('last_login_at'),
            'cosmeticTokens' => $this->cosmeticTokens($account),
            'birthDate' => $profile?->birth_date ? Carbon::parse($profile->birth_date)->locale('pt_BR')->translatedFormat('j \d\e F \d\e Y') : null,
        ]);
    }

    /** Cosmetic Tokens do Daily Reward: ficam em cada personagem (kv daily-reward.cosmetic-tokens); aqui, a soma da conta. */
    private function cosmeticTokens(Account $account): int
    {
        return $account->players()->pluck('id')
            ->sum(fn ($id) => (int) CanaryKv::get("player.{$id}.daily-reward.cosmetic-tokens"));
    }

    /**
     * Situação do VIP: o Canary guarda os dias em `premdays` e o fim do período em `lastday` (timestamp).
     *
     * @return array{active: bool, days: int, ends_at: ?Carbon}
     */
    private function vip(Account $account): array
    {
        $endsAt = $account->lastday ? Carbon::createFromTimestamp($account->lastday) : null;
        $active = $account->vip_days > 0 || ($endsAt?->isFuture() ?? false);

        return ['active' => $active, 'days' => $account->vip_days, 'ends_at' => $endsAt];
    }

    /** Oculta ou mostra o personagem na lista do client (com "Show Hidden Characters" desmarcado). */
    public function toggleHidden(Request $request, int $player)
    {
        $option = $this->option($request, $player);
        $option->hidden = ! $option->hidden;
        $option->save();

        return back()->with('status', $option->hidden ? 'Personagem oculto na lista do client.' : 'Personagem visível na lista do client.');
    }

    /** Marca o personagem principal (só um por conta) ou desmarca. */
    /** Troca o personagem principal (o do ranking de loyalty). Não dá para desmarcar: a conta sempre tem um. */
    public function setMain(Request $request, int $player)
    {
        $option = $this->option($request, $player);
        if ($option->main) {
            return back();
        }
        CharacterOption::makeMain($option->account_id, $player);

        return back()->with('status', 'Personagem principal definido.');
    }

    private function option(Request $request, int $player): CharacterOption
    {
        /** @var Account $account */
        $account = $request->user();
        abort_unless($account->players()->where('id', $player)->where('deletion', 0)->exists(), 404);

        return CharacterOption::firstOrNew(['player_id' => $player], ['account_id' => $account->id, 'hidden' => false, 'main' => false]);
    }
}
