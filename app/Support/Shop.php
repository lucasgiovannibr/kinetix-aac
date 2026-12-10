<?php

namespace App\Support;

use App\Models\AccountFreeze;
use App\Models\Canary\Account;
use App\Models\Canary\PlayerOnline;
use App\Models\FraudAlert;
use App\Models\ShopOrder;
use App\Models\ShopSubscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Loja com Stripe Checkout: o pagamento acontece na página do Stripe (o site nunca vê dados de cartão)
 * e o crédito só é feito pelo webhook assinado. Preços vêm sempre do config/ot.php, nunca do formulário.
 */
class Shop
{
    private const API = 'https://api.stripe.com/v1';

    public static function configured(): bool
    {
        return (bool) config('services.stripe.secret') && (bool) config('services.stripe.webhook_secret');
    }

    /** Produto avulso (coins ou vip) pelo id do config, ou null. */
    public static function product(string $id): ?array
    {
        $coinsName = config('ot.shop.coins_name');
        foreach (config('ot.shop.packages', []) as $p) {
            if ($p['id'] === $id) {
                $total = $p['coins'] + ($p['bonus'] ?? 0);

                return ['type' => 'coins', 'id' => $id, 'name' => number_format($total, 0, ',', '.')." {$coinsName}", 'coins' => $total, 'days' => 0, 'price' => (int) $p['price']];
            }
        }
        $rk = config('ot.shop.recovery_key');
        if ($rk && $rk['id'] === $id) {
            return ['type' => 'recovery_key', 'id' => $id, 'name' => 'Recovery Key', 'coins' => 0, 'days' => 0, 'price' => (int) $rk['price']];
        }
        foreach (config('ot.shop.vip', []) as $p) {
            if ($p['id'] === $id) {
                return ['type' => 'vip', 'id' => $id, 'name' => "{$p['days']} dias de VIP", 'coins' => 0, 'days' => (int) $p['days'], 'price' => (int) $p['price']];
            }
        }

        return null;
    }

    public static function subscription(string $id): ?array
    {
        foreach (config('ot.shop.subscriptions', []) as $p) {
            if ($p['id'] === $id) {
                return ['type' => 'subscription', 'id' => $id, 'name' => $p['name'], 'coins' => (int) ($p['coins'] ?? 0), 'days' => (int) $p['days'], 'price' => (int) $p['price']];
            }
        }

        return null;
    }

    public static function money(int $cents, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?? config('ot.shop.currency'));
        $value = number_format($cents / 100, 2, ',', '.');

        return $currency === 'BRL' ? "R$ {$value}" : "{$value} {$currency}";
    }

    /**
     * Receita paga por dia nos últimos 30 dias, só numa moeda (centavos).
     *
     * @return list<array{date: Carbon, cents: int}>
     */
    public static function dailyRevenue(string $currency): array
    {
        $tz = config('app.timezone');
        $start = now()->setTimezone($tz)->subDays(29)->startOfDay();
        $sums = ShopOrder::where('status', 'paid')->where('currency', $currency)->where('paid_at', '>=', $start)
            ->get(['paid_at', 'amount'])
            ->groupBy(fn ($o) => $o->paid_at->setTimezone($tz)->format('Y-m-d'))
            ->map->sum('amount');

        return collect(range(0, 29))->map(function (int $i) use ($start, $sums) {
            $date = $start->copy()->addDays($i);

            return ['date' => $date, 'cents' => (int) ($sums[$date->format('Y-m-d')] ?? 0)];
        })->all();
    }

    /**
     * Soma do valor dos pedidos da consulta, separada por moeda ("R$ 120,00 + 30,00 USD").
     * Somar moedas diferentes num número só daria um total errado.
     *
     * @param  Builder<ShopOrder>  $orders
     */
    public static function total(Builder $orders): string
    {
        $sums = (clone $orders)->reorder()->selectRaw('currency, sum(amount) as total')->groupBy('currency')
            ->pluck('total', 'currency')->filter();

        if ($sums->isEmpty()) {
            return self::money(0);
        }

        // A moeda da loja primeiro.
        $main = strtolower((string) config('ot.shop.currency'));

        return $sums->sortKeysUsing(fn ($a, $b) => ($b === $main) <=> ($a === $main) ?: strcmp($a, $b))
            ->map(fn ($cents, $currency) => self::money((int) $cents, $currency))
            ->implode(' + ');
    }

    // ------------------------------------------------------------ Stripe API

    private static function api(string $method, string $path, array $params = [], ?string $idempotencyKey = null): array
    {
        $req = Http::withToken((string) config('services.stripe.secret'))->asForm()->timeout(20);
        if ($idempotencyKey) {
            $req = $req->withHeaders(['Idempotency-Key' => $idempotencyKey]);
        }
        $res = $req->send($method, self::API.$path, ['form_params' => $params]);
        if ($res->failed()) {
            Log::warning('Stripe API error', ['path' => $path, 'status' => $res->status(), 'error' => $res->json('error.message')]);
            throw new RuntimeException('Não foi possível falar com o Stripe. Tente de novo em instantes.');
        }

        return $res->json();
    }

    /** Cria a sessão de pagamento do Stripe para o pedido e devolve a URL. */
    public static function checkout(ShopOrder $order, string $email): string
    {
        $isSub = $order->product_type === 'subscription';
        $params = [
            'mode' => $isSub ? 'subscription' : 'payment',
            'client_reference_id' => (string) $order->id,
            'metadata[order_id]' => (string) $order->id,
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => $order->currency,
            'line_items[0][price_data][unit_amount]' => $order->amount,
            'line_items[0][price_data][product_data][name]' => $order->product_name.' — '.config('ot.name'),
            'success_url' => route('shop.done', $order).'?result=success',
            'cancel_url' => route('shop.done', $order).'?result=cancel',
            'locale' => 'pt-BR',
        ];
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $params['customer_email'] = $email;
        }
        if ($isSub) {
            $params['line_items[0][price_data][recurring][interval]'] = 'month';
            $params['subscription_data[metadata][order_id]'] = (string) $order->id;
            $params['subscription_data[metadata][account_id]'] = (string) $order->account_id;
            $params['subscription_data[metadata][product_id]'] = $order->product_id;
        } else {
            $params['payment_intent_data[metadata][order_id]'] = (string) $order->id;
        }

        $session = self::api('POST', '/checkout/sessions', $params, 'order-'.$order->id);
        $order->update(['stripe_session_id' => $session['id']]);

        return $session['url'];
    }

    /** Cancela a assinatura no fim do período já pago. */
    public static function cancelSubscription(ShopSubscription $sub): void
    {
        $data = self::api('POST', '/subscriptions/'.$sub->stripe_subscription_id, ['cancel_at_period_end' => 'true']);
        $sub->update(['cancel_at_period_end' => (bool) ($data['cancel_at_period_end'] ?? true)]);
    }

    // ------------------------------------------------------------ webhook

    /** Confere a assinatura Stripe-Signature (HMAC SHA-256, tolerância de 5 minutos). */
    public static function verifySignature(string $payload, string $header, int $tolerance = 300): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');
        if ($secret === '' || $header === '') {
            return false;
        }
        $t = null;
        $sigs = [];
        foreach (explode(',', $header) as $part) {
            [$k, $v] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($k === 't') {
                $t = (int) $v;
            } elseif ($k === 'v1') {
                $sigs[] = $v;
            }
        }
        if (! $t || ! $sigs || abs(time() - $t) > $tolerance) {
            return false;
        }
        $expected = hash_hmac('sha256', "{$t}.{$payload}", $secret);
        foreach ($sigs as $sig) {
            if (hash_equals($expected, $sig)) {
                return true;
            }
        }

        return false;
    }

    public static function handleEvent(array $event): void
    {
        $obj = $event['data']['object'] ?? [];
        switch ($event['type'] ?? '') {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                $order = self::orderFromSession($obj);
                if (! $order) {
                    return;
                }
                if ($obj['mode'] === 'subscription' && ! empty($obj['subscription'])) {
                    $order->update(['stripe_subscription_id' => $obj['subscription']]);
                    ShopSubscription::updateOrCreate(['stripe_subscription_id' => $obj['subscription']], [
                        'account_id' => $order->account_id, 'product_id' => $order->product_id, 'status' => 'active',
                    ]);
                }
                // Guardado para achar o pedido se o pagamento for contestado (o aviso de contestação só traz o payment_intent).
                if (is_string($obj['payment_intent'] ?? null)) {
                    $order->update(['stripe_payment_intent_id' => $obj['payment_intent']]);
                }
                if (($obj['payment_status'] ?? '') === 'paid' && (int) ($obj['amount_total'] ?? -1) === $order->amount
                    && strtolower($obj['currency'] ?? '') === $order->currency) {
                    self::markPaid($order);
                }
                break;

            case 'checkout.session.async_payment_failed':
                self::orderFromSession($obj)?->update(['status' => 'failed']);
                break;

            case 'checkout.session.expired':
                $order = self::orderFromSession($obj);
                if ($order?->status === 'pending') {
                    $order->update(['status' => 'expired']);
                }
                break;

            case 'invoice.paid':
                self::subscriptionRenewal($obj);
                break;

            case 'charge.dispute.created':
                self::disputeOpened($obj);
                break;

            case 'customer.subscription.updated':
            case 'customer.subscription.deleted':
                ShopSubscription::where('stripe_subscription_id', $obj['id'] ?? '')->update([
                    'status' => $obj['status'] ?? 'canceled',
                    'cancel_at_period_end' => (bool) ($obj['cancel_at_period_end'] ?? false),
                    'current_period_end' => isset($obj['current_period_end']) ? date('Y-m-d H:i:s', $obj['current_period_end'])
                        : (isset($obj['items']['data'][0]['current_period_end']) ? date('Y-m-d H:i:s', $obj['items']['data'][0]['current_period_end']) : null),
                ]);
                break;
        }
    }

    private static function orderFromSession(array $session): ?ShopOrder
    {
        $id = (int) ($session['metadata']['order_id'] ?? $session['client_reference_id'] ?? 0);
        $order = ShopOrder::find($id);

        return $order && $order->stripe_session_id === ($session['id'] ?? null) ? $order : null;
    }

    /**
     * O comprador contestou o pagamento no banco (chargeback): marca o pedido, cria um alerta no antifraude e,
     * se ot.fraud.freeze_on_dispute, congela a economia da conta enquanto a equipe analisa.
     */
    private static function disputeOpened(array $dispute): void
    {
        $order = self::orderForDispute($dispute);
        $order?->update(['disputed_at' => now()]);
        $amount = self::money((int) ($dispute['amount'] ?? 0), $dispute['currency'] ?? null);
        $reason = (string) ($dispute['reason'] ?? 'não informado');

        FraudAlert::raise('dispute', 'dispute:'.($dispute['id'] ?? $dispute['charge'] ?? '?'), $order?->account_id, 'danger',
            $order ? "Pagamento do pedido #{$order->id} contestado no banco ({$amount})" : "Pagamento contestado no Stripe sem pedido achado ({$amount})",
            array_filter(['Pedido' => $order ? "#{$order->id} {$order->product_name}" : null, 'Coins do pedido' => $order?->coins,
                'Motivo dado pelo banco' => $reason, 'Cobrança no Stripe' => $dispute['charge'] ?? null]));

        if ($order && config('ot.fraud.freeze_on_dispute') && ! AccountFreeze::activeFor($order->account_id) && ($account = Account::find($order->account_id))) {
            AccountFreezes::freeze($account, [
                'level' => 'economy',
                'reason' => "Contestação de pagamento no Stripe (pedido #{$order->id}, motivo: {$reason})",
                'player_message' => "Olá! O pagamento do pedido #{$order->id} foi contestado junto ao banco ou à operadora do cartão. "
                    .'Enquanto isso é analisado, as ações de valor da sua conta ficam bloqueadas. Se a contestação foi um engano, responda este ticket.',
                'review_days' => 7,
            ]);
        }
    }

    /** Pedido da contestação: pelo payment_intent guardado; nos pedidos antigos, perguntando ao Stripe. */
    private static function orderForDispute(array $dispute): ?ShopOrder
    {
        $intent = is_string($dispute['payment_intent'] ?? null) ? $dispute['payment_intent'] : null;
        if ($intent && ($order = ShopOrder::where('stripe_payment_intent_id', $intent)->first())) {
            return $order;
        }

        try {
            if ($intent) {
                $sessionId = self::api('GET', '/checkout/sessions?payment_intent='.urlencode($intent))['data'][0]['id'] ?? null;
                if ($sessionId && ($order = ShopOrder::where('stripe_session_id', $sessionId)->first())) {
                    return $order;
                }
            }
            if (is_string($dispute['charge'] ?? null)) {
                $invoice = self::api('GET', '/charges/'.urlencode($dispute['charge']))['invoice'] ?? null;

                return $invoice ? ShopOrder::where('stripe_invoice_id', $invoice)->first() : null;
            }
        } catch (RuntimeException) {
            // Sem resposta do Stripe: o alerta é criado mesmo assim, sem o pedido.
        }

        return null;
    }

    /** Renovações mensais viram um pedido novo (a primeira cobrança já foi creditada pelo checkout). */
    private static function subscriptionRenewal(array $invoice): void
    {
        $subId = $invoice['subscription'] ?? ($invoice['parent']['subscription_details']['subscription'] ?? null);
        if (! $subId || ($invoice['billing_reason'] ?? '') !== 'subscription_cycle') {
            return;
        }
        $sub = ShopSubscription::where('stripe_subscription_id', $subId)->first();
        $plan = $sub ? self::subscription($sub->product_id) : null;
        if (! $sub || ! $plan || ShopOrder::where('stripe_invoice_id', $invoice['id'])->exists()) {
            return;
        }
        $order = ShopOrder::create([
            'account_id' => $sub->account_id, 'product_type' => 'subscription', 'product_id' => $plan['id'],
            'product_name' => $plan['name'].' (renovação)', 'coins' => $plan['coins'], 'vip_days' => $plan['days'],
            'amount' => (int) ($invoice['amount_paid'] ?? 0), 'currency' => strtolower($invoice['currency'] ?? config('ot.shop.currency')),
            'stripe_subscription_id' => $subId, 'stripe_invoice_id' => $invoice['id'],
            'stripe_payment_intent_id' => is_string($invoice['payment_intent'] ?? null) ? $invoice['payment_intent'] : null,
        ]);
        self::markPaid($order);
    }

    public static function markPaid(ShopOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $fresh = ShopOrder::whereKey($order->id)->lockForUpdate()->first();
            if ($fresh->status !== 'paid') {
                $fresh->update(['status' => 'paid', 'paid_at' => now()]);
            }
        });
        self::credit($order->fresh());
    }

    /**
     * Credita o que falta do pedido. Coins: na hora (o Canary lê o saldo direto do banco).
     * VIP: só com a conta fora do jogo, porque o servidor guarda o tempo de VIP em memória e sobrescreveria.
     */
    public static function credit(ShopOrder $order): void
    {
        if ($order->status !== 'paid') {
            return;
        }
        if ($order->product_type === 'recovery_key') {
            RecoveryKey::issueForOrder($order);

            return;
        }
        $canary = DB::connection('canary');

        if ($order->coins && ! $order->coins_credited_at) {
            $claimed = ShopOrder::whereKey($order->id)->whereNull('coins_credited_at')->update(['coins_credited_at' => now()]);
            if ($claimed) {
                $column = config('ot.shop.coin_column') === 'coins' ? 'coins' : 'coins_transferable';
                $canary->table('accounts')->where('id', $order->account_id)->increment($column, $order->coins);
                $canary->table('coins_transactions')->insert([
                    'account_id' => $order->account_id, 'type' => 1, 'coin_type' => $column === 'coins' ? 1 : 3,
                    'amount' => $order->coins, 'description' => "Loja do site: pedido #{$order->id}",
                ]);
            }
        }

        if ($order->vip_days && ! $order->vip_credited_at) {
            $online = PlayerOnline::whereIn('player_id', $canary->table('players')->where('account_id', $order->account_id)->pluck('id'))->exists();
            if ($online) {
                return;
            }
            $claimed = ShopOrder::whereKey($order->id)->whereNull('vip_credited_at')->update(['vip_credited_at' => now()]);
            if ($claimed) {
                $acc = $canary->table('accounts')->where('id', $order->account_id)->first(['lastday', 'premdays_purchased']);
                $lastDay = max((int) $acc->lastday, time()) + $order->vip_days * 86400;
                $canary->table('accounts')->where('id', $order->account_id)->update([
                    'lastday' => $lastDay,
                    'premdays' => intdiv($lastDay - time(), 86400),
                    'premdays_purchased' => (int) $acc->premdays_purchased + $order->vip_days,
                ]);
            }
        }
    }
}
