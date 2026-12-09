<?php

namespace App\Http\Controllers;

use App\Models\ShopOrder;
use App\Models\ShopSubscription;
use App\Support\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class ShopController extends Controller
{
    /** Passo 1: escolher o produto. */
    public function index(Request $request)
    {
        return view('shop.index', [
            'configured' => Shop::configured(),
            'orders' => ShopOrder::where('account_id', $request->user()->id)->latest()->limit(10)->get(),
            'balance' => $this->balance($request),
        ]);
    }

    /** Passo 2: revisar e aceitar os termos. */
    public function review(Request $request, string $product)
    {
        $item = Shop::product($product) ?? Shop::subscription($product) ?? abort(404);
        if ($item['type'] === 'subscription' && $this->activeSubscription($request)) {
            return redirect()->route('shop.subscriptions')->withErrors(['shop' => 'Sua conta já tem uma assinatura ativa.']);
        }

        return view('shop.review', ['item' => $item, 'configured' => Shop::configured()]);
    }

    /** Cria o pedido e manda para o pagamento no Stripe. */
    public function checkout(Request $request, string $product)
    {
        $item = Shop::product($product) ?? Shop::subscription($product) ?? abort(404);
        $request->validate(['terms' => ['accepted']], ['terms.accepted' => 'É preciso aceitar os termos para continuar.']);
        abort_unless(Shop::configured(), 503);
        $account = $request->user();
        if ($item['type'] === 'subscription' && $this->activeSubscription($request)) {
            return redirect()->route('shop.subscriptions')->withErrors(['shop' => 'Sua conta já tem uma assinatura ativa.']);
        }

        $order = ShopOrder::create([
            'account_id' => $account->id, 'product_type' => $item['type'], 'product_id' => $item['id'],
            'product_name' => $item['name'], 'coins' => $item['coins'], 'vip_days' => $item['days'],
            'amount' => $item['price'], 'currency' => strtolower(config('ot.shop.currency')),
        ]);

        try {
            return redirect()->away(Shop::checkout($order, (string) $account->email));
        } catch (RuntimeException $e) {
            $order->update(['status' => 'failed']);

            return back()->withErrors(['shop' => $e->getMessage()]);
        }
    }

    /** Passo 3: volta do Stripe. O crédito em si vem pelo webhook. */
    public function done(Request $request, ShopOrder $order)
    {
        abort_unless($order->account_id === $request->user()->id, 404);
        Shop::credit($order);

        return view('shop.done', ['order' => $order->fresh(), 'cancelled' => $request->query('result') === 'cancel' && $order->status === 'pending']);
    }

    public function subscriptions(Request $request)
    {
        return view('shop.subscriptions', [
            'configured' => Shop::configured(),
            'current' => ShopSubscription::where('account_id', $request->user()->id)->latest()->first(),
        ]);
    }

    public function cancelSubscription(Request $request)
    {
        $sub = $this->activeSubscription($request) ?? abort(404);
        try {
            Shop::cancelSubscription($sub);
        } catch (RuntimeException $e) {
            return back()->withErrors(['shop' => $e->getMessage()]);
        }

        return back()->with('status', 'Renovação cancelada. Os benefícios continuam até o fim do período já pago.');
    }

    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        if (! Shop::verifySignature($payload, (string) $request->header('Stripe-Signature'))) {
            return response('Assinatura inválida', 400);
        }
        $event = json_decode($payload, true);
        if (! is_array($event)) {
            return response('JSON inválido', 400);
        }
        try {
            Shop::handleEvent($event);
        } catch (\Throwable $e) {
            Log::error('Stripe webhook falhou', ['event' => $event['id'] ?? null, 'error' => $e->getMessage()]);

            return response('Erro', 500); // o Stripe tenta de novo
        }

        return response('ok');
    }

    private function activeSubscription(Request $request): ?ShopSubscription
    {
        return ShopSubscription::where('account_id', $request->user()->id)->whereIn('status', ['active', 'trialing', 'past_due'])->first();
    }

    private function balance(Request $request): array
    {
        $acc = $request->user()->fresh();

        return ['coins' => (int) $acc->coins + (int) $acc->coins_transferable, 'vip_days' => max(0, intdiv((int) $acc->lastday - time(), 86400))];
    }
}
