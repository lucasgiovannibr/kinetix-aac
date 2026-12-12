<?php

namespace App\Support;

use App\Models\FraudAlert;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Regras do antifraude. Cada regra olha uma janela recente e cria alertas com FraudAlert::raise() (o mesmo caso
 * nunca vira dois alertas). Limites em config('ot.fraud'). Rode por `ot:detect-fraud` (agendado) ou pelo painel.
 *
 * As regras de login suspeito ficam em LoginDetector.
 *
 * Fora do alcance: vendas no market entre contas do mesmo dono (o Canary não grava quem comprou de quem).
 */
class FraudDetector
{
    /** Janela olhada pelas regras de pedidos e ajustes. */
    private const LOOKBACK_DAYS = 30;

    /** @return array<string, int> regra => alertas novos */
    public static function run(): array
    {
        return [
            'credits' => self::credits(),
            'new_account_transfer' => self::newAccountTransfers(),
            'transfer_funnel' => self::transferFunnels(),
            'buy_then_transfer' => self::buyThenTransfer(),
            'staff_adjust' => self::staffAdjustments(),
            'bazaar_shared_ip' => self::bazaarSharedIp(),
        ] + LoginDetector::run();
    }

    /** Todo pedido pago com coins tem exatamente um "Loja do site: pedido #N" no extrato, e vice-versa. */
    public static function credits(): int
    {
        $since = now()->subDays(self::LOOKBACK_DAYS);
        $ledger = DB::connection('canary')->table('coins_transactions')->where('type', 1)
            ->where('description', 'like', 'Loja do site: pedido #%')->where('timestamp', '>=', $since)
            ->get(['account_id', 'amount', 'description'])
            ->groupBy(fn ($r) => (int) substr($r->description, strlen('Loja do site: pedido #')));
        $orders = ShopOrder::where('coins', '>', 0)
            ->where(fn ($q) => $q->where('coins_credited_at', '>=', $since)->orWhereIn('id', $ledger->keys()->all()))
            ->get()->keyBy('id');
        $new = 0;

        foreach ($orders as $order) {
            $rows = $ledger[$order->id] ?? collect();
            if ($order->status === 'paid' && $order->coins_credited_at && $rows->isEmpty()) {
                $new += (int) (bool) FraudAlert::raise('credit_missing', "order:{$order->id}", $order->account_id, 'danger',
                    "Pedido #{$order->id} consta como creditado, mas as coins não aparecem no extrato",
                    ['Pedido' => "#{$order->id}", 'Coins' => $order->coins, 'Creditado em' => $order->coins_credited_at->format('d/m/Y H:i')]);
            }
            if ($rows->count() > 1) {
                $new += (int) (bool) FraudAlert::raise('credit_duplicate', "order:{$order->id}", $order->account_id, 'danger',
                    "Pedido #{$order->id} foi creditado {$rows->count()} vezes",
                    ['Pedido' => "#{$order->id}", 'Coins do pedido' => $order->coins, 'Coins creditadas' => (int) $rows->sum('amount')]);
            }
        }

        foreach ($ledger as $orderId => $rows) {
            $order = $orders[$orderId] ?? null;
            if (! $order || $order->status !== 'paid' || (int) $rows->first()->account_id !== (int) $order->account_id) {
                $new += (int) (bool) FraudAlert::raise('credit_orphan', "order:{$orderId}", (int) $rows->first()->account_id, 'danger',
                    "Coins creditadas como \"pedido #{$orderId}\" sem um pedido pago dessa conta",
                    ['Pedido citado' => "#{$orderId}", 'Coins' => (int) $rows->sum('amount'), 'Situação do pedido' => $order?->status ?? 'não existe']);
            }
        }

        return $new;
    }

    /** Conta criada há poucos dias que já recebeu muitas coins transferidas. */
    public static function newAccountTransfers(): int
    {
        $cfg = config('ot.fraud');
        $new = 0;
        self::received(now()->subDays($cfg['new_account_days']))
            ->filter(fn ($r) => (int) $r->creation >= now()->subDays($cfg['new_account_days'])->timestamp)
            ->groupBy('account_id')
            ->each(function (Collection $rows, $accountId) use ($cfg, &$new) {
                $total = (int) $rows->sum('coin_amount');
                if ($total < $cfg['new_account_transfer_coins']) {
                    return;
                }
                $new += (int) (bool) FraudAlert::raise('new_account_transfer', "account:{$accountId}", (int) $accountId, 'warning',
                    "Conta criada há menos de {$cfg['new_account_days']} dias recebeu {$total} coins transferidas",
                    ['Coins recebidas' => $total, 'Transferências' => $rows->count(), 'De' => self::senders($rows)->implode(', '),
                        'Conta criada em' => Carbon::createFromTimestamp((int) $rows->first()->creation)->format('d/m/Y')]);
            });

        return $new;
    }

    /** Muitas contas diferentes mandando coins para a mesma (padrão de venda de coins por dinheiro real). */
    public static function transferFunnels(): int
    {
        $cfg = config('ot.fraud');
        $new = 0;
        self::received(now()->subDays($cfg['funnel_days']))->groupBy('account_id')
            ->each(function (Collection $rows, $accountId) use ($cfg, &$new) {
                $senders = self::senders($rows);
                if ($senders->count() < $cfg['funnel_senders']) {
                    return;
                }
                // Um alerta por conta e semana: se o padrão continuar, a equipe vê de novo na semana seguinte.
                $new += (int) (bool) FraudAlert::raise('transfer_funnel', "account:{$accountId}:".now()->format('o-W'), (int) $accountId, 'warning',
                    "{$senders->count()} personagens diferentes mandaram coins para esta conta em {$cfg['funnel_days']} dias",
                    ['Coins recebidas' => (int) $rows->sum('coin_amount'), 'De' => $senders->implode(', ')]);
            });

        return $new;
    }

    /** Pagou pela loja e, logo depois, transferiu boa parte das coins para outro jogador (cartão roubado, revenda). */
    public static function buyThenTransfer(): int
    {
        $cfg = config('ot.fraud');
        $new = 0;
        ShopOrder::where('status', 'paid')->where('amount', '>', 0)->where('coins', '>', 0)
            ->where('paid_at', '>=', now()->subDays(self::LOOKBACK_DAYS))->get()
            ->each(function (ShopOrder $order) use ($cfg, &$new) {
                $sent = DB::connection('canary')->table('store_history')->where('account_id', $order->account_id)
                    ->where('description', 'like', Economy::TRANSFER_SENT)
                    ->whereBetween('time', [$order->paid_at->timestamp, $order->paid_at->timestamp + $cfg['buy_transfer_hours'] * 3600])
                    ->get(['coin_amount', 'description']);
                $coins = (int) -$sent->sum('coin_amount');
                if ($coins <= 0 || $coins * 100 < $order->coins * $cfg['buy_transfer_share']) {
                    return;
                }
                $to = $sent->map(fn ($r) => substr($r->description, strlen('You transferred this amount to ')))->unique()->implode(', ');
                $new += (int) (bool) FraudAlert::raise('buy_then_transfer', "order:{$order->id}", $order->account_id, 'warning',
                    "Comprou {$order->coins} coins (pedido #{$order->id}) e transferiu {$coins} em até {$cfg['buy_transfer_hours']} h",
                    ['Pedido' => "#{$order->id}", 'Pago em' => $order->paid_at->format('d/m/Y H:i'), 'Transferidas' => $coins, 'Para' => $to]);
            });

        return $new;
    }

    /** Ajustes de coins grandes, e ajustes para contas que dividem IP com quem fez o ajuste. */
    public static function staffAdjustments(): int
    {
        $limit = (int) config('ot.fraud.staff_adjust_coins');
        $new = 0;
        StaffAuditLog::where('action', 'coins.adjust')->where('created_at', '>=', now()->subDays(self::LOOKBACK_DAYS))->with('actor')->get()
            ->each(function (StaffAuditLog $log) use ($limit, &$new) {
                $amount = (int) ($log->data['amount'] ?? 0);
                $details = ['Quem ajustou' => $log->actor?->name ?? '—', 'Coins' => $amount, 'Motivo' => $log->reason ?? '—', 'Quando' => $log->created_at->format('d/m/Y H:i')];
                if (abs($amount) >= $limit) {
                    $new += (int) (bool) FraudAlert::raise('staff_large_adjust', "log:{$log->id}", $log->target_id, 'info',
                        "Ajuste de {$amount} coins feito por {$details['Quem ajustou']}", $details);
                }
                if ($amount > 0 && $log->account_id && $log->target_id && self::shareIp((int) $log->account_id, (int) $log->target_id)) {
                    $new += (int) (bool) FraudAlert::raise('staff_related_adjust', "log:{$log->id}", $log->target_id, 'danger',
                        "{$details['Quem ajustou']} deu {$amount} coins para uma conta que usa o mesmo IP que ele", $details);
                }
            });

        return $new;
    }

    /** Lance em leilão do Bazaar vindo de uma conta com o mesmo IP do vendedor (inflar o preço). */
    public static function bazaarSharedIp(): int
    {
        $new = 0;
        DB::connection('canary')->table('character_auction_bids')
            ->join('character_auctions', 'character_auctions.id', '=', 'character_auction_bids.auction_id')
            ->join('players', 'players.id', '=', 'character_auctions.player_id')
            ->whereColumn('character_auction_bids.account_id', '!=', 'character_auctions.seller_account_id')
            ->where('character_auctions.end_at', '>=', now()->subDays(self::LOOKBACK_DAYS)->timestamp)
            ->get(['character_auction_bids.account_id as bidder', 'character_auctions.seller_account_id as seller', 'character_auctions.id as auction', 'players.name'])
            ->unique(fn ($r) => "{$r->auction}:{$r->bidder}")
            ->each(function ($row) use (&$new) {
                if (! self::shareIp((int) $row->bidder, (int) $row->seller)) {
                    return;
                }
                $new += (int) (bool) FraudAlert::raise('bazaar_shared_ip', "auction:{$row->auction}:{$row->bidder}", (int) $row->bidder, 'warning',
                    "Deu lance no leilão de {$row->name}, vendido por uma conta do mesmo IP",
                    ['Leilão' => "#{$row->auction} ({$row->name})", 'Conta do vendedor' => "#{$row->seller}"]);
            });

        return $new;
    }

    /** Transferências recebidas (store_history) desde a data, com a data de criação da conta. */
    private static function received(Carbon $since): Collection
    {
        return DB::connection('canary')->table('store_history')
            ->join('accounts', 'accounts.id', '=', 'store_history.account_id')
            ->where('store_history.description', 'like', Economy::TRANSFER_RECEIVED)
            ->where('store_history.time', '>=', $since->timestamp)
            ->get(['store_history.account_id', 'store_history.coin_amount', 'store_history.description', 'accounts.creation']);
    }

    /** Nomes de quem mandou, tirados de "Fulano transferred you this amount.". */
    private static function senders(Collection $rows): Collection
    {
        return $rows->map(fn ($r) => substr($r->description, 0, -strlen(' transferred you this amount.')))->unique()->values();
    }

    /** As duas contas têm personagens que entraram no jogo pelo mesmo IP. */
    private static function shareIp(int $accountA, int $accountB): bool
    {
        $players = DB::connection('canary')->table('players')->where('lastip', '>', 0);
        $ips = (clone $players)->where('account_id', $accountA)->pluck('lastip')->unique()->all();

        return $ips && (clone $players)->where('account_id', $accountB)->whereIn('lastip', $ips)->exists();
    }
}
