<?php

namespace App\Support;

use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffMember;
use App\Models\Ticket;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Consulta de contas e personagens para o painel da equipe: busca e a ficha completa de uma conta
 * (personagens, IPs, banimentos, compras, tickets e contas que usaram o mesmo IP).
 */
class AccountLookup
{
    /** `accounts.type` do Canary. */
    public const ACCOUNT_TYPES = [1 => 'Normal', 2 => 'Tutor', 3 => 'Senior Tutor', 4 => 'Gamemaster', 5 => 'Community Manager', 6 => 'God'];

    /** `players.group_id` do Canary (data/XML/groups.xml). */
    public const GROUPS = [1 => 'Jogador', 2 => 'Tutor', 3 => 'Senior Tutor', 4 => 'Gamemaster', 5 => 'Community Manager', 6 => 'God'];

    /** Filtros rápidos da lista de contas. */
    public const FILTERS = ['all' => 'Todas', 'online' => 'Online agora', 'new' => 'Novas (7 dias)', 'vip' => 'VIP', 'banned' => 'Banidas', 'staff' => 'Equipe do site'];

    /** Ordenações da lista de contas. */
    public const SORTS = ['recent' => 'Mais recentes', 'login' => 'Último login no jogo', 'level' => 'Maior level', 'coins' => 'Mais coins'];

    /** Uma conta pelo número, nome ou e-mail exatos (como no comando ot:staff e no painel da equipe). */
    public static function find(string $key): ?Account
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }

        return Account::query()
            ->when(ctype_digit($key), fn ($q) => $q->whereKey((int) $key), fn ($q) => $q->where('name', $key)->orWhere('email', $key))
            ->first();
    }

    /**
     * Contas cujo número, nome ou e-mail bate com a busca, que têm um personagem com esse nome
     * ou, se a busca for um IP, que entraram por último com ele. Sem busca, todas as contas.
     */
    public static function search(string $term, string $filter = 'all', string $sort = 'recent', int $perPage = 20): LengthAwarePaginator
    {
        $db = DB::connection('canary');
        $like = '%'.addcslashes($term, '%_\\').'%';
        $now = time();
        $ip = filter_var($term, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? self::ipValue($term) : null;
        $activeBan = fn ($q) => $q->from('account_bans')->whereColumn('account_bans.account_id', 'accounts.id')
            ->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now));

        return $db->table('accounts')
            ->when($ip !== null, fn ($q) => $q->where(fn ($q) => $q
                ->whereIn('accounts.id', fn ($sub) => $sub->from('players')->select('account_id')->where('lastip', $ip))
                ->orWhereIn('accounts.id', AccountEvent::where('ip', $term)->distinct()->limit(500)->pluck('account_id'))))
            ->when($term !== '' && $ip === null, fn ($q) => $q->where(fn ($q) => $q
                ->when(ctype_digit($term), fn ($q) => $q->orWhere('accounts.id', (int) $term))
                ->orWhere('accounts.name', 'like', $like)
                ->orWhere('accounts.email', 'like', $like)
                ->orWhereIn('accounts.id', fn ($sub) => $sub->from('players')->select('account_id')->where('name', 'like', $like))))
            ->when($filter === 'online', fn ($q) => $q->whereIn('accounts.id', fn ($sub) => $sub->from('players')->select('players.account_id')
                ->join('players_online', 'players_online.player_id', '=', 'players.id')))
            ->when($filter === 'new', fn ($q) => $q->where('accounts.creation', '>=', $now - 7 * 86400))
            ->when($filter === 'vip', fn ($q) => $q->where(fn ($q) => $q->where('accounts.premdays', '>', 0)->orWhere('accounts.lastday', '>', $now)))
            ->when($filter === 'banned', fn ($q) => $q->whereExists($activeBan))
            ->when($filter === 'staff', fn ($q) => $q->whereIn('accounts.id', StaffMember::pluck('account_id')->all() ?: [0]))
            ->select('accounts.id', 'accounts.name', 'accounts.email', 'accounts.creation', 'accounts.premdays', 'accounts.lastday')
            ->selectRaw('accounts.coins + accounts.coins_transferable as total_coins')
            ->selectSub(fn ($q) => $q->from('players')->selectRaw('count(*)')->whereColumn('players.account_id', 'accounts.id')->where('deletion', 0), 'characters')
            ->selectSub(fn ($q) => $q->from('players')->select('name')->whereColumn('players.account_id', 'accounts.id')->where('deletion', 0)->orderByDesc('level')->limit(1), 'main_character')
            ->selectSub(fn ($q) => $q->from('players')->select('level')->whereColumn('players.account_id', 'accounts.id')->where('deletion', 0)->orderByDesc('level')->limit(1), 'main_level')
            ->selectSub(fn ($q) => $q->from('players')->select('vocation')->whereColumn('players.account_id', 'accounts.id')->where('deletion', 0)->orderByDesc('level')->limit(1), 'main_vocation')
            ->selectSub(fn ($q) => $q->from('players')->selectRaw('max(lastlogin)')->whereColumn('players.account_id', 'accounts.id'), 'last_login')
            ->selectSub(fn ($q) => $q->from('players')->join('players_online', 'players_online.player_id', '=', 'players.id')
                ->selectRaw('count(*)')->whereColumn('players.account_id', 'accounts.id'), 'online')
            ->selectSub(fn ($q) => $activeBan($q)->selectRaw('count(*)'), 'banned')
            ->when($sort === 'login', fn ($q) => $q->orderByDesc('last_login'))
            ->when($sort === 'level', fn ($q) => $q->orderByDesc('main_level'))
            ->when($sort === 'coins', fn ($q) => $q->orderByDesc('total_coins'))
            ->orderByDesc('accounts.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Números do topo da lista de contas e contas novas por dia (30 dias).
     *
     * @return array{total: int, new7: int, online: int, banned: int, vip: int, daily: list<array{date: Carbon, total: int}>}
     */
    public static function overview(): array
    {
        $db = DB::connection('canary');
        $now = time();
        $tz = config('app.timezone');
        $start = now()->setTimezone($tz)->subDays(29)->startOfDay();
        $created = $db->table('accounts')->where('creation', '>=', $start->timestamp)->pluck('creation')
            ->countBy(fn ($ts) => Carbon::createFromTimestamp((int) $ts)->setTimezone($tz)->format('Y-m-d'));

        return [
            'total' => $db->table('accounts')->count(),
            'new7' => $db->table('accounts')->where('creation', '>=', $now - 7 * 86400)->count(),
            'online' => $db->table('players_online')->join('players', 'players.id', '=', 'players_online.player_id')->distinct()->count('players.account_id'),
            'banned' => $db->table('account_bans')->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now))->count(),
            'vip' => $db->table('accounts')->where(fn ($q) => $q->where('premdays', '>', 0)->orWhere('lastday', '>', $now))->count(),
            'daily' => collect(range(0, 29))->map(function (int $i) use ($start, $created) {
                $date = $start->copy()->addDays($i);

                return ['date' => $date, 'total' => (int) ($created[$date->format('Y-m-d')] ?? 0)];
            })->all(),
        ];
    }

    /**
     * Tudo o que a equipe precisa ver de uma conta.
     *
     * @return array<string, mixed>
     */
    public static function details(Account $account): array
    {
        $db = DB::connection('canary');

        $online = $db->table('players_online')->pluck('player_id')->flip();
        $characters = $db->table('players')->where('account_id', $account->id)
            ->orderByDesc('level')
            ->get(['id', 'name', 'level', 'vocation', 'group_id', 'lastlogin', 'lastip', 'deletion', 'balance', 'town_id'])
            ->map(function ($p) use ($online) {
                $p->vocation_name = config('ot.vocations')[$p->vocation] ?? 'Desconhecida';
                $p->group_name = self::GROUPS[(int) $p->group_id] ?? "Grupo {$p->group_id}";
                $p->online = $online->has($p->id);
                $p->ip = self::ip((int) $p->lastip);
                $p->last_login = $p->lastlogin > 0 ? self::date((int) $p->lastlogin) : null;

                return $p;
            });

        $punishments = self::punishments($account->id);

        return [
            'account' => [
                'id' => $account->id,
                'name' => $account->name,
                'email' => $account->email,
                'type' => self::ACCOUNT_TYPES[(int) $account->type] ?? "Tipo {$account->type}",
                'created' => $account->creation > 0 ? self::date((int) $account->creation) : null,
                'vip_days' => $account->vip_days,
                'coins' => (int) $account->coins,
                'coins_transferable' => (int) $account->coins_transferable,
                'two_factor' => TwoFactor::method($account->id),
                'web_login' => ($at = DB::table('account_web_logins')->where('account_id', $account->id)->value('last_login_at')) ? Carbon::parse($at) : null,
                'staff' => StaffMember::where('account_id', $account->id)->first(),
            ],
            'characters' => $characters,
            'ban' => $punishments['ban'],
            'banHistory' => $punishments['history'],
            'sharedIp' => self::sharedIp($account->id, $characters->pluck('lastip')->filter()->unique()->values()),
            'orders' => ShopOrder::where('account_id', $account->id)->latest('id')->limit(10)->get()->map(fn (ShopOrder $o) => (object) [
                'id' => $o->id,
                'product' => $o->product_name,
                'price' => Shop::money((int) $o->amount, $o->currency),
                'status' => ShopOrder::STATUSES[$o->status] ?? $o->status,
                'paid' => $o->status === 'paid',
                'date' => $o->created_at,
            ]),
            'tickets' => Ticket::where('account_id', $account->id)->latest('id')->limit(10)->get(),
        ];
    }

    /**
     * Outras contas cujos personagens entraram por último com um dos IPs desta conta (multi-conta, troca de dono).
     *
     * @param  Collection<int, int>  $ips
     * @return Collection<int, object{account_id: int, account_name: string, name: string, ip: string}>
     */
    private static function sharedIp(int $accountId, Collection $ips): Collection
    {
        if ($ips->isEmpty()) {
            return collect();
        }

        return DB::connection('canary')->table('players')
            ->join('accounts', 'accounts.id', '=', 'players.account_id')
            ->whereIn('players.lastip', $ips->all())
            ->where('players.account_id', '!=', $accountId)
            ->orderBy('accounts.name')->orderBy('players.name')
            ->limit(50)
            ->get(['players.account_id', 'accounts.name as account_name', 'players.name', 'players.lastip'])
            ->map(function ($row) {
                $row->ip = self::ip((int) $row->lastip);

                return $row;
            });
    }

    /** @param  Collection<int, string>  $bannerNames */
    /**
     * Banimento em vigor e os 20 anteriores da conta (motivo, início, fim e quem baniu).
     *
     * @return array{ban: ?object, history: Collection<int, object>}
     */
    public static function punishments(int $accountId): array
    {
        $db = DB::connection('canary');
        $now = time();

        $ban = $db->table('account_bans')->where('account_id', $accountId)
            ->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now))->first();
        $history = $db->table('account_ban_history')->where('account_id', $accountId)->orderByDesc('banned_at')->limit(20)->get();
        $bannerNames = $db->table('players')->whereIn('id', collect([$ban?->banned_by])->merge($history->pluck('banned_by'))->filter())->pluck('name', 'id');

        return [
            'ban' => $ban ? self::banRow($ban, (int) $ban->expires_at, $bannerNames) : null,
            'history' => $history->map(fn ($b) => self::banRow($b, (int) $b->expired_at, $bannerNames)),
        ];
    }

    private static function banRow(object $ban, int $until, Collection $bannerNames): object
    {
        return (object) [
            'reason' => $ban->reason,
            'banned_at' => self::date((int) $ban->banned_at),
            'until' => $until > 0 ? self::date($until) : null,
            'by' => $bannerNames[$ban->banned_by] ?? '—',
        ];
    }

    /**
     * IP guardado pelo Canary em `players.lastip` (uint32 na ordem de bytes da rede, lido como little-endian).
     */
    public static function ip(int $value): ?string
    {
        return $value > 0 ? long2ip(unpack('N', pack('V', $value))[1]) : null;
    }

    /** O inverso de ip(): o número que o Canary grava em `players.lastip` para um IPv4. */
    public static function ipValue(string $ip): int
    {
        return unpack('V', pack('N', ip2long($ip)))[1];
    }

    private static function date(int $timestamp): Carbon
    {
        return Carbon::createFromTimestamp($timestamp)->setTimezone(config('app.timezone'));
    }
}
