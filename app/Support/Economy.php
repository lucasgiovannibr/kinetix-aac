<?php

namespace App\Support;

use App\Models\ShopOrder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Números da economia do servidor para o painel (só leitura): de onde as coins nascem (pagamento ou não),
 * onde são gastas na loja do jogo, transferências entre jogadores, gold no banco e o market.
 *
 * O Canary grava as transferências de coins entre jogadores só em `store_history` (o recebedor ganha as coins por
 * UPDATE direto, sem linha em `coins_transactions`). Por isso transferências são lidas de `store_history`.
 */
class Economy
{
    /** Descrições que o Canary grava em store_history numa transferência (data/libs/gamestore/parsers.lua). */
    public const TRANSFER_RECEIVED = '% transferred you this amount.';

    public const TRANSFER_SENT = 'You transferred this amount to %';

    /** Venda concluída no market: o Canary grava uma linha por lado; 255 (ACCEPTEDEX) é a de quem aceitou a oferta. */
    private const MARKET_TRADE_STATE = 255;

    /**
     * Coins que entraram na economia por mês: vendidas (pedido pago), códigos, equipe, enquetes e outras
     * (comandos do servidor). paidShare = % que veio de pagamento.
     *
     * @return list<array{month: Carbon, revenue: string, sold: int, codes: int, staff: int, polls: int, other: int, total: int, paidShare: ?int}>
     */
    public static function emissionByMonth(int $months = 6): array
    {
        $tz = config('app.timezone');
        $start = now()->setTimezone($tz)->startOfMonth()->subMonthsNoOverflow($months - 1);
        $key = fn ($date) => Carbon::parse($date)->setTimezone($tz)->format('Y-m');

        $orders = ShopOrder::where('status', 'paid')->where('coins', '>', 0)->where('paid_at', '>=', $start)
            ->get(['paid_at', 'amount', 'coins'])->groupBy(fn ($o) => $key($o->paid_at));
        $ledger = DB::connection('canary')->table('coins_transactions')->where('type', 1)->where('timestamp', '>=', $start)
            ->get(['amount', 'description', 'timestamp'])->groupBy(fn ($r) => $key($r->timestamp));

        $rows = [];
        for ($month = $start->copy(); $month->lte(now()->setTimezone($tz)); $month->addMonthNoOverflow()) {
            $m = $month->format('Y-m');
            $paid = ($orders[$m] ?? collect());
            $entries = ($ledger[$m] ?? collect())->groupBy(fn ($r) => CoinLedger::sourceOf($r->description));
            $row = [
                'month' => $month->copy(),
                'revenue' => Shop::money((int) $paid->where('amount', '>', 0)->sum('amount')),
                'sold' => (int) $paid->where('amount', '>', 0)->sum('coins'),
                'codes' => (int) $paid->where('amount', 0)->sum('coins'),
                'staff' => (int) ($entries['staff'] ?? collect())->sum('amount'),
                'polls' => (int) ($entries['poll'] ?? collect())->sum('amount'),
                'other' => (int) ($entries['other'] ?? collect())->sum('amount'),
            ];
            $row['total'] = $row['sold'] + $row['codes'] + $row['staff'] + $row['polls'] + $row['other'];
            $row['paidShare'] = $row['total'] > 0 ? (int) round($row['sold'] * 100 / $row['total']) : null;
            $rows[] = $row;
        }

        return array_reverse($rows);
    }

    /**
     * O que foi comprado na loja do jogo nos últimos dias (sem contar transferências).
     *
     * @return array{total: int, purchases: int, top: list<array{name: string, coins: int, count: int}>}
     */
    public static function storeSpending(int $days = 30): array
    {
        $rows = DB::connection('canary')->table('store_history')->where('time', '>=', now()->subDays($days)->timestamp)
            ->where('coin_amount', '<', 0)->where('description', 'not like', self::TRANSFER_SENT)
            ->get(['description', 'coin_amount']);

        return [
            'total' => (int) -$rows->sum('coin_amount'),
            'purchases' => $rows->count(),
            'top' => $rows->groupBy('description')
                ->map(fn ($g, $name) => ['name' => (string) $name, 'coins' => (int) -$g->sum('coin_amount'), 'count' => $g->count()])
                ->sortByDesc('coins')->take(8)->values()->all(),
        ];
    }

    /**
     * Transferências de coins entre jogadores nos últimos dias, com as contas que mais receberam.
     *
     * @return array{total: int, count: int, top: list<array{account_id: int, name: ?string, coins: int, count: int}>}
     */
    public static function transfers(int $days = 30): array
    {
        $rows = DB::connection('canary')->table('store_history')
            ->leftJoin('accounts', 'accounts.id', '=', 'store_history.account_id')
            ->where('store_history.time', '>=', now()->subDays($days)->timestamp)
            ->where('store_history.description', 'like', self::TRANSFER_RECEIVED)
            ->get(['store_history.account_id', 'store_history.coin_amount', 'accounts.name']);

        return [
            'total' => (int) $rows->sum('coin_amount'),
            'count' => $rows->count(),
            'top' => $rows->groupBy('account_id')
                ->map(fn ($g, $id) => ['account_id' => (int) $id, 'name' => $g->first()->name, 'coins' => (int) $g->sum('coin_amount'), 'count' => $g->count()])
                ->sortByDesc('coins')->take(8)->values()->all(),
        ];
    }

    /**
     * Gold guardado no banco dos personagens (o que está no chão, na mochila ou no depot o banco não soma).
     *
     * @return array{total: int, holders: int, top: list<object>}
     */
    public static function gold(): array
    {
        $players = DB::connection('canary')->table('players')->where('deletion', 0);

        return [
            'total' => (int) (clone $players)->sum('balance'),
            'holders' => (clone $players)->where('balance', '>', 0)->count(),
            'top' => (clone $players)->where('balance', '>', 0)->orderByDesc('balance')->limit(8)->get(['name', 'account_id', 'balance'])->all(),
        ];
    }

    /**
     * Market nos últimos dias: vendas, gold movimentado e os itens mais negociados. Para cada item, o preço médio
     * dos últimos 7 dias comparado ao do período anterior: change em %, null quando não há base de comparação.
     *
     * @return array{trades: int, volume: int, top: list<array{name: string, volume: int, trades: int, recent: ?int, before: ?int, change: ?int}>}
     */
    public static function market(int $days = 30): array
    {
        $rows = DB::connection('canary')->table('market_history')->where('state', self::MARKET_TRADE_STATE)
            ->where('inserted', '>=', now()->subDays($days)->timestamp)
            ->get(['itemtype', 'amount', 'price', 'inserted']);
        $names = $rows->isEmpty() ? [] : CanaryData::itemNames();
        $recentFrom = now()->subDays(7)->timestamp;
        $avg = fn ($g) => $g->sum('amount') > 0 ? (int) round($g->sum(fn ($r) => $r->price * $r->amount) / $g->sum('amount')) : null;

        return [
            'trades' => $rows->count(),
            'volume' => (int) $rows->sum(fn ($r) => $r->price * $r->amount),
            'top' => $rows->groupBy('itemtype')->map(function ($g, $item) use ($names, $recentFrom, $avg) {
                $recent = $avg($g->where('inserted', '>=', $recentFrom));
                $before = $avg($g->where('inserted', '<', $recentFrom));

                return [
                    'name' => $names[$item] ?? "Item #{$item}",
                    'volume' => (int) $g->sum(fn ($r) => $r->price * $r->amount),
                    'trades' => $g->count(),
                    'recent' => $recent,
                    'before' => $before,
                    'change' => $recent !== null && $before ? (int) round(($recent - $before) * 100 / $before) : null,
                ];
            })->sortByDesc('volume')->take(10)->values()->all(),
        ];
    }
}
