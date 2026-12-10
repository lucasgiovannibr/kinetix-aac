<?php

namespace App\Support;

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

    /**
     * Contas cujo número, nome ou e-mail bate com a busca, ou que têm um personagem com esse nome.
     * Sem busca, as contas criadas mais recentemente.
     */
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

    public static function search(string $term, int $perPage = 20): LengthAwarePaginator
    {
        $db = DB::connection('canary');
        $like = '%'.addcslashes($term, '%_\\').'%';
        $now = time();

        return $db->table('accounts')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q
                ->when(ctype_digit($term), fn ($q) => $q->orWhere('accounts.id', (int) $term))
                ->orWhere('accounts.name', 'like', $like)
                ->orWhere('accounts.email', 'like', $like)
                ->orWhereIn('accounts.id', fn ($sub) => $sub->from('players')->select('account_id')->where('name', 'like', $like))))
            ->select('accounts.id', 'accounts.name', 'accounts.email', 'accounts.creation', 'accounts.premdays')
            ->selectSub(fn ($q) => $q->from('players')->selectRaw('count(*)')->whereColumn('players.account_id', 'accounts.id')->where('deletion', 0), 'characters')
            ->selectSub(fn ($q) => $q->from('players')->select('name')->whereColumn('players.account_id', 'accounts.id')->where('deletion', 0)->orderByDesc('level')->limit(1), 'main_character')
            ->selectSub(fn ($q) => $q->from('account_bans')->selectRaw('count(*)')->whereColumn('account_bans.account_id', 'accounts.id')
                ->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now)), 'banned')
            ->orderByDesc('accounts.id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Tudo o que a equipe precisa ver de uma conta.
     *
     * @return array<string, mixed>
     */
    public static function details(Account $account): array
    {
        $db = DB::connection('canary');
        $now = time();

        $online = $db->table('players_online')->pluck('player_id')->flip();
        $characters = $db->table('players')->where('account_id', $account->id)
            ->orderByDesc('level')
            ->get(['id', 'name', 'level', 'vocation', 'group_id', 'lastlogin', 'lastip', 'deletion', 'balance'])
            ->map(function ($p) use ($online) {
                $p->vocation_name = config('ot.vocations')[$p->vocation] ?? 'Desconhecida';
                $p->group_name = self::GROUPS[(int) $p->group_id] ?? "Grupo {$p->group_id}";
                $p->online = $online->has($p->id);
                $p->ip = self::ip((int) $p->lastip);
                $p->last_login = $p->lastlogin > 0 ? self::date((int) $p->lastlogin) : null;

                return $p;
            });

        $ban = $db->table('account_bans')->where('account_id', $account->id)
            ->where(fn ($q) => $q->where('expires_at', '<=', 0)->orWhere('expires_at', '>', $now))->first();
        $banHistory = $db->table('account_ban_history')->where('account_id', $account->id)->orderByDesc('banned_at')->limit(20)->get();
        $bannerNames = $db->table('players')->whereIn('id', collect([$ban?->banned_by])->merge($banHistory->pluck('banned_by'))->filter())->pluck('name', 'id');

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
            'ban' => $ban ? self::banRow($ban, $ban->expires_at, $bannerNames) : null,
            'banHistory' => $banHistory->map(fn ($b) => self::banRow($b, $b->expired_at, $bannerNames)),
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

    private static function date(int $timestamp): Carbon
    {
        return Carbon::createFromTimestamp($timestamp)->setTimezone(config('app.timezone'));
    }
}
