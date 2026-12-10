<?php

namespace App\Support;

use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Extrato de coins do Canary (coins_transactions) e ajuste manual pela equipe.
 * type: 1 entrada, 2 saída. coin_type: 1 coins comuns, 2 tournament coins, 3 transferíveis.
 * O servidor lê o saldo direto do banco, então o ajuste vale na hora, mesmo com o jogador online.
 */
class CoinLedger
{
    public const COIN_TYPES = [1 => 'Coins', 3 => 'Transferíveis', 2 => 'Tournament'];

    /** Coluna de accounts => coin_type do extrato. */
    public const COLUMNS = ['coins_transferable' => 3, 'coins' => 1];

    public const DIRECTIONS = ['in' => 'Entradas', 'out' => 'Saídas'];

    /** Movimentação a partir deste valor aparece destacada no extrato (conferir se faz sentido). */
    public const LARGE = 5000;

    /** Origem da movimentação, descoberta pela descrição gravada por quem a fez. */
    public const SOURCES = [
        'shop' => ['Loja do site', 'Loja do site%'],
        'bazaar' => ['Char Bazaar', 'Character Auction%'],
        'staff' => ['Equipe', 'Ajuste da equipe%'],
        'poll' => ['Enquetes', 'Enquete:%'],
    ];

    /**
     * Filtros: account (id), direction (in|out), coin_type, source (chave de SOURCES ou other), search,
     * from/to (datas Y-m-d no fuso do site), large (só movimentações a partir de LARGE).
     *
     * @param  array{account?: ?int, direction?: string, coin_type?: ?int, source?: string, search?: string, from?: ?string, to?: ?string, large?: bool}  $filters
     */
    public static function query(array $filters = []): Builder
    {
        $direction = $filters['direction'] ?? '';
        $source = self::SOURCES[$filters['source'] ?? ''] ?? null;
        $search = $filters['search'] ?? '';
        $tz = config('app.timezone');

        return DB::connection('canary')->table('coins_transactions')
            ->leftJoin('accounts', 'accounts.id', '=', 'coins_transactions.account_id')
            ->select('coins_transactions.*', 'accounts.name as account_name')
            ->when($filters['account'] ?? null, fn ($q, $id) => $q->where('coins_transactions.account_id', $id))
            ->when($direction === 'in', fn ($q) => $q->where('coins_transactions.type', 1))
            ->when($direction === 'out', fn ($q) => $q->where('coins_transactions.type', 2))
            ->when($filters['coin_type'] ?? null, fn ($q, $type) => $q->where('coins_transactions.coin_type', $type))
            ->when($source, fn ($q) => $q->where('coins_transactions.description', 'like', $source[1]))
            ->when(($filters['source'] ?? '') === 'other', fn ($q) => $q->where(function ($q) {
                foreach (self::SOURCES as [, $pattern]) {
                    $q->where('coins_transactions.description', 'not like', $pattern);
                }
            }))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->where('coins_transactions.timestamp', '>=', Carbon::parse($d, $tz)->startOfDay()))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->where('coins_transactions.timestamp', '<=', Carbon::parse($d, $tz)->endOfDay()))
            ->when($filters['large'] ?? false, fn ($q) => $q->where('coins_transactions.amount', '>=', self::LARGE))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('coins_transactions.description', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('accounts.name', $search)))
            ->orderByDesc('coins_transactions.id');
    }

    /** @param  array<string, mixed>  $filters */
    public static function paginate(array $filters = [], int $perPage = 30): LengthAwarePaginator
    {
        return self::query($filters)->paginate($perPage)->withQueryString();
    }

    /**
     * Dá (amount > 0) ou tira (amount < 0) coins de uma conta, registra no extrato do jogo e no log de auditoria.
     *
     * @param  array<string, mixed>  $auditData  dados a mais no log (ex.: quem pediu, num ajuste aprovado por outra pessoa)
     *
     * @throws ValidationException quando a conta não tem saldo para a retirada
     */
    public static function adjust(Account $account, int $amount, string $column, string $reason, array $auditData = []): void
    {
        $coinType = self::COLUMNS[$column];
        $db = DB::connection('canary');

        [$before, $after] = $db->transaction(function () use ($db, $account, $amount, $column, $coinType, $reason) {
            $balance = (int) $db->table('accounts')->where('id', $account->id)->lockForUpdate()->value($column);
            if ($balance + $amount < 0) {
                throw ValidationException::withMessages([
                    'amount' => 'A conta tem só '.number_format($balance, 0, ',', '.').' '.mb_strtolower(self::COIN_TYPES[$coinType]).'; não dá para tirar '.number_format(-$amount, 0, ',', '.').'.',
                ]);
            }
            $db->table('accounts')->where('id', $account->id)->update([$column => $balance + $amount]);
            $db->table('coins_transactions')->insert([
                'account_id' => $account->id, 'type' => $amount > 0 ? 1 : 2, 'coin_type' => $coinType,
                'amount' => abs($amount), 'description' => 'Ajuste da equipe: '.$reason,
            ]);

            return [$balance, $balance + $amount];
        });

        StaffAuditLog::record('coins.adjust', ['type' => 'account', 'id' => $account->id, 'label' => $account->name], $reason, [
            'amount' => $amount, 'coin_type' => self::COIN_TYPES[$coinType], 'from' => $before, 'to' => $after, ...$auditData,
        ]);
    }

    /** Credita coins numa conta (recompensa do site) e registra no extrato do jogo. */
    public static function credit(int $accountId, int $amount, string $column, string $description): void
    {
        $db = DB::connection('canary');
        $db->transaction(function () use ($db, $accountId, $amount, $column, $description) {
            $db->table('accounts')->where('id', $accountId)->increment($column, $amount);
            $db->table('coins_transactions')->insert([
                'account_id' => $accountId, 'type' => 1, 'coin_type' => self::COLUMNS[$column],
                'amount' => $amount, 'description' => mb_substr($description, 0, 255),
            ]);
        });
    }

    /** Chave de SOURCES pela descrição gravada (other quando não bate com nenhuma). */
    public static function sourceOf(?string $description): string
    {
        foreach (self::SOURCES as $key => [, $pattern]) {
            if (str_starts_with((string) $description, rtrim($pattern, '%'))) {
                return $key;
            }
        }

        return 'other';
    }

    /**
     * Entradas e saídas por origem desde uma data, maior volume primeiro.
     *
     * @return list<array{source: string, label: string, in: int, out: int}>
     */
    public static function flowBySource(\DateTimeInterface $since): array
    {
        $rows = DB::connection('canary')->table('coins_transactions')->where('timestamp', '>=', $since)
            ->get(['type', 'amount', 'description']);
        $labels = collect(self::SOURCES)->map(fn ($s) => $s[0])->put('other', 'Outros (jogo, servidor)');

        return $rows->groupBy(fn ($r) => self::sourceOf($r->description))
            ->map(fn ($group, $key) => [
                'source' => $key, 'label' => $labels[$key],
                'in' => (int) $group->where('type', 1)->sum('amount'), 'out' => (int) $group->where('type', 2)->sum('amount'),
            ])
            ->sortByDesc(fn ($r) => $r['in'] + $r['out'])->values()->all();
    }

    /**
     * Entradas e saídas por dia nos últimos N dias.
     *
     * @return list<array{date: Carbon, in: int, out: int}>
     */
    public static function dailyFlow(int $days = 30): array
    {
        $start = now()->subDays($days - 1)->startOfDay();
        $sums = DB::connection('canary')->table('coins_transactions')->where('timestamp', '>=', $start)
            ->get(['type', 'amount', 'timestamp'])
            ->groupBy(fn ($r) => Carbon::parse($r->timestamp)->format('Y-m-d'));

        return collect(range(0, $days - 1))->map(function (int $i) use ($start, $sums) {
            $date = $start->copy()->addDays($i);
            $day = $sums[$date->format('Y-m-d')] ?? collect();

            return ['date' => $date, 'in' => (int) $day->where('type', 1)->sum('amount'), 'out' => (int) $day->where('type', 2)->sum('amount')];
        })->all();
    }

    /** Totais de entrada e saída desde uma data (para os números do painel). */
    public static function totalsSince(\DateTimeInterface $since): object
    {
        return DB::connection('canary')->table('coins_transactions')->where('timestamp', '>=', $since)
            ->selectRaw('coalesce(sum(case when type = 1 then amount end), 0) as coins_in, coalesce(sum(case when type = 2 then amount end), 0) as coins_out')
            ->first();
    }
}
