<?php

namespace App\Http\Controllers;

use App\Models\Canary\Account;
use App\Models\Canary\PlayerOnline;
use App\Models\CharacterOption;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $players = $account->players()->where('deletion', 0)->orderBy('name')->get();
        $online = PlayerOnline::whereIn('player_id', $players->pluck('id'))->pluck('player_id')->all();
        $options = CharacterOption::whereIn('player_id', $players->pluck('id'))->get()->keyBy('player_id');

        $reports = \App\Models\Ticket::of($account->id)->where('category', 'report')->latest()->limit(5)->get();
        $openTickets = \App\Models\Ticket::of($account->id)->where('status', '!=', 'closed')->count();

        $deletions = \App\Models\CharacterDeletion::where('account_id', $account->id)->get()->keyBy('player_id');

        return view('account.show', compact('account', 'players', 'online', 'options', 'reports', 'openTickets', 'deletions') + ['vip' => $this->vip($account)]);
    }

    /** Gerenciar Conta: dados da conta e troca de senha. */
    public function manage(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        // Banimentos atuais e antigos da conta (tabelas do Canary).
        $db = \Illuminate\Support\Facades\DB::connection('canary');
        $active = $db->table('account_bans')->where('account_id', $account->id)
            ->get(['reason', 'banned_at', 'expires_at as ends_at'])->each(fn ($b) => $b->active = true);
        $past = $db->table('account_ban_history')->where('account_id', $account->id)
            ->get(['reason', 'banned_at', 'expired_at as ends_at'])->each(fn ($b) => $b->active = false);
        $punishments = $active->concat($past)->sortByDesc('banned_at')->values();

        return view('account.manage', [
            'account' => $account, 'vip' => $this->vip($account), 'punishments' => $punishments,
            'loyalty' => \App\Support\Loyalty::points($account),
            'badges' => \App\Support\AccountBadges::visible($account),
            'deletion' => \App\Models\AccountDeletion::where('account_id', $account->id)->first(),
            'twofa' => \App\Support\TwoFactor::method($account->id),
            'hasRecoveryKey' => \Illuminate\Support\Facades\DB::table('account_recovery_keys')->where('account_id', $account->id)->whereNull('used_at')->exists(),
            'profile' => \Illuminate\Support\Facades\DB::table('account_profiles')->where('account_id', $account->id)->first(),
        ]);
    }

    /**
     * Situação do VIP: o Canary guarda os dias em `premdays` e o fim do período em `lastday` (timestamp).
     *
     * @return array{active: bool, days: int, ends_at: ?\Illuminate\Support\Carbon}
     */
    private function vip(Account $account): array
    {
        $endsAt = $account->lastday ? \Illuminate\Support\Carbon::createFromTimestamp($account->lastday) : null;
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
    public function toggleMain(Request $request, int $player)
    {
        $option = $this->option($request, $player);
        $main = ! $option->main;
        if ($main) {
            CharacterOption::where('account_id', $option->account_id)->update(['main' => false]);
        }
        $option->main = $main;
        $option->save();

        return back()->with('status', $main ? 'Personagem principal definido.' : 'Personagem principal removido.');
    }

    private function option(Request $request, int $player): CharacterOption
    {
        /** @var Account $account */
        $account = $request->user();
        abort_unless($account->players()->where('id', $player)->where('deletion', 0)->exists(), 404);

        return CharacterOption::firstOrNew(['player_id' => $player], ['account_id' => $account->id, 'hidden' => false, 'main' => false]);
    }
}
