<?php

namespace App\Support;

use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\ShopSubscription;
use App\Models\WorldSnapshot;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Relatórios do negócio para o painel: vendas, pagantes, produtos, contas novas, contas ativas e online, num período
 * comparado com o período anterior de mesmo tamanho. Valores em centavos, só na moeda principal da loja (outras
 * moedas aparecem à parte). Os dias seguem o fuso do site.
 */
class BusinessReport
{
    /** Períodos da tela: dias => nome. */
    public const PERIODS = [7 => '7 dias', 30 => '30 dias', 90 => '90 dias', 365 => '12 meses'];

    /** Até quantos dias o gráfico mostra uma barra por dia (acima disso, uma por mês). */
    public const DAILY_UP_TO = 90;

    public const TOP_BUYERS = 10;

    private CarbonImmutable $start;

    private CarbonImmutable $end;

    private string $currency;

    /** @var Collection<int, object{account_id: int, amount: int, paid_at: string, product_type: string, product_name: string}> */
    private Collection $orders;

    public function __construct(public readonly int $days)
    {
        // Dias inteiros: de 00:00 do primeiro dia até o fim de hoje (7 dias = hoje e os 6 anteriores).
        $this->end = CarbonImmutable::now()->endOfDay();
        $this->start = $this->end->subDays($days)->addSecond();
        $this->currency = strtolower((string) config('ot.shop.currency'));
        $this->orders = $this->paidOrders($this->start, $this->end);
    }

    /** Período válido a partir do ?days= (padrão 30). */
    public static function days(mixed $value): int
    {
        return array_key_exists((int) $value, self::PERIODS) ? (int) $value : 30;
    }

    /** Começo do período (dia inteiro, no fuso do site). */
    public function start(): CarbonImmutable
    {
        return $this->start;
    }

    /**
     * Números do topo, cada um com o valor do período anterior para comparar.
     *
     * @return array<string, array{value: int, previous: int, change: ?int, trend: string}>
     */
    public function totals(): array
    {
        $previous = $this->paidOrders($this->start->subDays($this->days), $this->start);
        $payers = $this->orders->pluck('account_id')->unique();
        $previousPayers = $previous->pluck('account_id')->unique();

        $values = [
            'revenue' => [(int) $this->orders->sum('amount'), (int) $previous->sum('amount')],
            'orders' => [$this->orders->count(), $previous->count()],
            'payers' => [$payers->count(), $previousPayers->count()],
            'average' => [$this->orders->count() ? intdiv((int) $this->orders->sum('amount'), $this->orders->count()) : 0,
                $previous->count() ? intdiv((int) $previous->sum('amount'), $previous->count()) : 0],
            'arppu' => [$payers->count() ? intdiv((int) $this->orders->sum('amount'), $payers->count()) : 0,
                $previousPayers->count() ? intdiv((int) $previous->sum('amount'), $previousPayers->count()) : 0],
            'newAccounts' => [$this->newAccounts($this->start, $this->end)->count(), $this->newAccounts($this->start->subDays($this->days), $this->start)->count()],
        ];

        return array_map(function (array $pair) {
            $change = $pair[1] > 0 ? (int) round(($pair[0] - $pair[1]) / $pair[1] * 100) : null;

            return [
                'value' => $pair[0],
                'previous' => $pair[1],
                'change' => $change,
                'trend' => $change === null ? 'Sem base anterior' : ($change >= 0 ? '+' : '').$change.'% vs. anterior',
            ];
        }, $values);
    }

    /**
     * Pagantes do período: quem comprou pela primeira vez agora e quem já tinha comprado antes.
     *
     * @return array{total: int, new: int, returning: int, newRevenue: int, returningRevenue: int}
     */
    public function payers(): array
    {
        $payers = $this->orders->pluck('account_id')->unique()->values();
        $returning = ShopOrder::where('status', 'paid')->where('amount', '>', 0)->where('paid_at', '<', $this->start)
            ->whereIn('account_id', $payers)->distinct()->pluck('account_id')->map(fn ($id) => (int) $id)->all();
        $isReturning = fn (object $order) => in_array((int) $order->account_id, $returning, true);

        return [
            'total' => $payers->count(),
            'new' => $payers->count() - count($returning),
            'returning' => count($returning),
            'newRevenue' => (int) $this->orders->reject($isReturning)->sum('amount'),
            'returningRevenue' => (int) $this->orders->filter($isReturning)->sum('amount'),
        ];
    }

    /**
     * Contas criadas no período e quantas delas já compraram algo.
     *
     * @return array{created: int, paying: int, rate: ?int}
     */
    public function conversion(): array
    {
        $created = $this->newAccounts($this->start, $this->end);
        $paying = $created->isEmpty() ? 0 : ShopOrder::where('status', 'paid')->where('amount', '>', 0)
            ->whereIn('account_id', $created)->distinct()->count('account_id');

        return ['created' => $created->count(), 'paying' => $paying, 'rate' => $created->count() ? (int) round($paying / $created->count() * 100) : null];
    }

    /**
     * Receita e contas novas por dia (até 90 dias) ou por mês.
     *
     * @return list<array{label: string, short: string, revenue: int, orders: int, payers: int, accounts: int}>
     */
    public function series(): array
    {
        $monthly = $this->days > self::DAILY_UP_TO;
        $key = fn (CarbonImmutable $date) => $monthly ? $date->format('Y-m') : $date->format('Y-m-d');
        $buckets = [];
        for ($date = $monthly ? $this->start->startOfMonth() : $this->start; $date <= $this->end; $date = $monthly ? $date->addMonth() : $date->addDay()) {
            $buckets[$key($date)] = [
                'label' => $monthly ? DisplayDate::format($date, 'month') : DisplayDate::format($date, 'date'),
                'short' => $monthly ? $date->format('m/Y') : $date->format('d/m'),
                'revenue' => 0, 'orders' => 0, 'payers' => [], 'accounts' => 0,
            ];
        }
        foreach ($this->orders as $order) {
            $bucket = $key(CarbonImmutable::parse($order->paid_at)->setTimezone(config('app.timezone')));
            if (isset($buckets[$bucket])) {
                $buckets[$bucket]['revenue'] += (int) $order->amount;
                $buckets[$bucket]['orders']++;
                $buckets[$bucket]['payers'][(int) $order->account_id] = true;
            }
        }
        foreach (Account::where('creation', '>=', $this->start->timestamp)->pluck('creation') as $created) {
            $bucket = $key(CarbonImmutable::createFromTimestamp((int) $created, config('app.timezone')));
            if (isset($buckets[$bucket])) {
                $buckets[$bucket]['accounts']++;
            }
        }

        return array_values(array_map(fn (array $b) => ['payers' => count($b['payers'])] + $b, $buckets));
    }

    /**
     * O que vendeu: por produto, do que mais rendeu para o que menos rendeu.
     *
     * @return Collection<int, object{name: string, type: string, orders: int, revenue: int, share: int}>
     */
    public function products(): Collection
    {
        $total = max(1, (int) $this->orders->sum('amount'));

        return $this->orders->groupBy(fn (object $o) => $o->product_type.'|'.$o->product_name)
            ->map(fn (Collection $group) => (object) [
                'name' => $group->first()->product_name ?: (ShopOrder::TYPES[$group->first()->product_type] ?? $group->first()->product_type),
                'type' => ShopOrder::TYPES[$group->first()->product_type] ?? $group->first()->product_type,
                'orders' => $group->count(),
                'revenue' => (int) $group->sum('amount'),
                'share' => (int) round($group->sum('amount') / $total * 100),
            ])->sortByDesc('revenue')->values();
    }

    /**
     * Contas que mais gastaram no período.
     *
     * @return Collection<int, object{account_id: int, name: string, orders: int, revenue: int}>
     */
    public function topBuyers(): Collection
    {
        $top = $this->orders->groupBy('account_id')
            ->map(fn (Collection $group, $id) => (object) ['account_id' => (int) $id, 'orders' => $group->count(), 'revenue' => (int) $group->sum('amount')])
            ->sortByDesc('revenue')->take(self::TOP_BUYERS)->values();
        $names = Account::whereIn('id', $top->pluck('account_id'))->pluck('name', 'id');

        return $top->each(fn (object $row) => $row->name = $names[$row->account_id] ?? "Conta {$row->account_id}");
    }

    /**
     * Pagamentos contestados no cartão (chargeback) no período e vendas em outras moedas.
     *
     * @return array{disputes: int, disputedRevenue: int, otherCurrencies: array<string, int>}
     */
    public function exceptions(): array
    {
        $disputed = ShopOrder::whereBetween('disputed_at', [$this->start, $this->end]);

        return [
            'disputes' => (clone $disputed)->count(),
            'disputedRevenue' => (int) (clone $disputed)->where('currency', $this->currency)->sum('amount'),
            'otherCurrencies' => ShopOrder::where('status', 'paid')->where('amount', '>', 0)->where('currency', '!=', $this->currency)
                ->whereBetween('paid_at', [$this->start, $this->end])->groupBy('currency')
                ->selectRaw('currency, SUM(amount) as cents')->pluck('cents', 'currency')->map(fn ($cents) => (int) $cents)->all(),
        ];
    }

    /**
     * Assinaturas agora e no período.
     *
     * @return array{active: int, cancelling: int, started: int}
     */
    public function subscriptions(): array
    {
        $active = ShopSubscription::whereIn('status', ['active', 'trialing', 'past_due']);

        return [
            'active' => (clone $active)->count(),
            'cancelling' => (clone $active)->where('cancel_at_period_end', true)->count(),
            'started' => ShopSubscription::whereBetween('created_at', [$this->start, $this->end])->count(),
        ];
    }

    /**
     * Público: contas que entraram no jogo nos últimos 7 e 30 dias (agora) e online médio e máximo no período.
     *
     * @return array{active7: int, active30: int, averageOnline: ?int, peakOnline: ?int}
     */
    public function audience(): array
    {
        $active = fn (int $days) => (int) DB::connection('canary')->table('players')
            ->where('lastlogin', '>=', now()->subDays($days)->timestamp)->distinct()->count('account_id');
        $snapshots = WorldSnapshot::whereBetween('taken_at', [$this->start, $this->end])->where('up', true);

        return [
            'active7' => $active(7),
            'active30' => $active(30),
            'averageOnline' => (clone $snapshots)->exists() ? (int) round((float) (clone $snapshots)->avg('online')) : null,
            'peakOnline' => (clone $snapshots)->exists() ? (int) (clone $snapshots)->max('online') : null,
        ];
    }

    /** @return Collection<int, object> */
    private function paidOrders(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return ShopOrder::where('status', 'paid')->where('amount', '>', 0)->where('currency', $this->currency)
            ->where('paid_at', '>=', $from)->where('paid_at', '<', $to)
            ->toBase()->get(['account_id', 'amount', 'paid_at', 'product_type', 'product_name']);
    }

    /** @return Collection<int, int> ids das contas criadas no intervalo */
    private function newAccounts(CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        return Account::where('creation', '>=', $from->timestamp)->where('creation', '<', $to->timestamp)->pluck('id');
    }
}
