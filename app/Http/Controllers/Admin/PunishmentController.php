<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BanAccountRequest;
use App\Http\Requests\Admin\BanIpRequest;
use App\Models\Canary\Account;
use App\Models\StaffMember;
use App\Support\AccountLookup;
use App\Support\Punishments;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Banimentos de conta e de IP e bloqueios de nome (namelock), gravados nas tabelas do Canary.
 * Mesma permissão de banir, no mundo principal (até o Canary ter `world_id` nos personagens).
 */
class PunishmentController extends Controller
{
    public const TABS = ['accounts' => 'Contas banidas', 'ips' => 'IPs banidos', 'namelocks' => 'Nomes bloqueados', 'history' => 'Banimentos encerrados'];

    public function index(Request $request): View
    {
        $this->authorizeBan();
        $tab = array_key_exists($t = (string) $request->query('tab'), self::TABS) ? $t : 'accounts';
        $db = DB::connection('canary');
        $now = time();
        $active = fn ($q) => $q->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now));
        $date = fn (int $ts) => $ts > 0 ? Carbon::createFromTimestamp($ts)->setTimezone(config('app.timezone')) : null;

        $rows = match ($tab) {
            'accounts' => $db->table('account_bans')->tap($active)
                ->leftJoin('accounts', 'accounts.id', '=', 'account_bans.account_id')
                ->leftJoin('players as staff', 'staff.id', '=', 'account_bans.banned_by')
                ->select('account_bans.*', 'accounts.name as account_name', 'staff.name as banned_by_name')
                ->orderByDesc('account_bans.banned_at'),
            'ips' => $db->table('ip_bans')->tap($active)
                ->leftJoin('players as staff', 'staff.id', '=', 'ip_bans.banned_by')
                ->select('ip_bans.*', 'staff.name as banned_by_name')->orderByDesc('ip_bans.banned_at'),
            'namelocks' => $db->table('player_namelocks')
                ->join('players', 'players.id', '=', 'player_namelocks.player_id')
                ->leftJoin('players as staff', 'staff.id', '=', 'player_namelocks.namelocked_by')
                ->select('player_namelocks.*', 'players.name', 'players.account_id', 'staff.name as banned_by_name')
                ->orderByDesc('player_namelocks.namelocked_at'),
            'history' => $db->table('account_ban_history')
                ->leftJoin('accounts', 'accounts.id', '=', 'account_ban_history.account_id')
                ->leftJoin('players as staff', 'staff.id', '=', 'account_ban_history.banned_by')
                ->select('account_ban_history.*', 'accounts.name as account_name', 'staff.name as banned_by_name')
                ->orderByDesc('account_ban_history.expired_at'),
        };
        $rows = $rows->paginate(25)->withQueryString();
        $rows->getCollection()->transform(function ($row) use ($date) {
            $row->since = $date((int) ($row->banned_at ?? $row->namelocked_at));
            $row->until = $date((int) ($row->expires_at ?? $row->expired_at ?? 0));
            $row->ip_text = isset($row->ip) ? AccountLookup::ip((int) $row->ip) : null;

            return $row;
        });

        return view('admin.punishments.index', [
            'tab' => $tab,
            'tabs' => self::TABS,
            'rows' => $rows,
            'counts' => [
                'accounts' => $db->table('account_bans')->tap($active)->count(),
                'ips' => $db->table('ip_bans')->tap($active)->count(),
                'namelocks' => $db->table('player_namelocks')->count(),
            ],
            'reasons' => Punishments::REASONS,
            'durations' => Punishments::DURATIONS,
        ]);
    }

    public function banAccount(BanAccountRequest $request, Account $account): RedirectResponse
    {
        $this->authorizeBan();

        if ($account->id === $request->user()->id || StaffMember::where('account_id', $account->id)->exists()) {
            return back()->with('status', 'Contas da equipe não podem ser banidas pelo painel. Retire o cargo antes.');
        }

        $data = $request->validated();
        $error = Punishments::banAccount($account, Punishments::reasonText($data['reason'], $data['details'] ?? null),
            (int) $data['days'], $request->user(), $request->boolean('with_ip'));

        return $error
            ? back()->withInput()->with('status', $error)
            : redirect()->route('admin.players.show', ['account' => $account->id, 'tab' => 'security'])->with('status', 'Conta banida.');
    }

    public function unbanAccount(Request $request, Account $account): RedirectResponse
    {
        $this->authorizeBan();
        $note = $request->validate(['unban_reason' => ['required', 'string', 'min:3', 'max:255']])['unban_reason'];

        return back()->with('status', Punishments::unbanAccount($account, $note, $request->user())
            ? 'Banimento retirado. A conta já pode entrar no jogo.' : 'Esta conta não está banida.');
    }

    public function banIp(BanIpRequest $request): RedirectResponse
    {
        $this->authorizeBan();
        $data = $request->validated();
        $error = Punishments::banIp($data['ip'], Punishments::reasonText($data['reason'], $data['details'] ?? null), (int) $data['days'], $request->user());

        return $error ? back()->withInput()->with('status', $error)
            : redirect()->route('admin.bans', ['tab' => 'ips'])->with('status', "IP {$data['ip']} banido.");
    }

    public function unbanIp(Request $request, int $ip): RedirectResponse
    {
        $this->authorizeBan();
        $note = $request->validate(['unban_reason' => ['required', 'string', 'min:3', 'max:255']])['unban_reason'];

        return back()->with('status', Punishments::unbanIp($ip, $note, $request->user()) ? 'Banimento do IP retirado.' : 'Este IP não está banido.');
    }

    public function namelock(Request $request, Account $account): RedirectResponse
    {
        $this->authorizeBan();
        $data = $request->validate([
            'player_id' => ['required', 'integer'],
            'namelock_reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);
        $player = DB::connection('canary')->table('players')->where('id', $data['player_id'])
            ->where('account_id', $account->id)->where('deletion', 0)->first(['id', 'name', 'account_id']);
        if (! $player) {
            return back()->withErrors(['player_id' => 'Escolha um personagem desta conta.']);
        }

        $error = Punishments::namelock($player, $data['namelock_reason'], $request->user());

        return back()->with('status', $error ?? "Nome de {$player->name} bloqueado. Ele só entra no jogo depois de trocar de nome.");
    }

    public function removeNamelock(Request $request, int $player): RedirectResponse
    {
        $this->authorizeBan();
        $note = $request->validate(['unban_reason' => ['required', 'string', 'min:3', 'max:255']])['unban_reason'];
        $row = DB::connection('canary')->table('players')->where('id', $player)->first(['id', 'name', 'account_id']);

        return back()->with('status', $row && Punishments::removeNamelock($row, $note, $request->user())
            ? "Bloqueio de nome de {$row->name} retirado." : 'Este personagem não está com o nome bloqueado.');
    }

    private function authorizeBan(): void
    {
        Gate::authorize(StaffPermission::PlayersBan->value, Worlds::default());
    }
}
