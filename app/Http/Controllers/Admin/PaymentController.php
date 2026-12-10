<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\ShopSubscription;
use App\Models\StaffAuditLog;
use App\Support\AccountLookup;
use App\Support\Shop;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pedidos da loja (Stripe e códigos de resgate), assinaturas e receita. */
class PaymentController extends Controller
{
    /** Filtros rápidos da lista: situações do pedido e "Falta creditar". */
    private const FILTERS = ['paid' => 'Pagos', 'pending' => 'Aguardando pagamento', 'uncredited' => 'Falta creditar', 'failed' => 'Falharam', 'expired' => 'Expirados'];

    public function index(Request $request): View
    {
        $filter = array_key_exists($f = (string) $request->query('status'), self::FILTERS) ? $f : '';
        $type = array_key_exists($t = (string) $request->query('type'), ShopOrder::TYPES) ? $t : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);

        $orders = ShopOrder::query()
            ->when($filter === 'uncredited', fn ($q) => $q->uncredited())
            ->when($filter !== '' && $filter !== 'uncredited', fn ($q) => $q->where('status', $filter))
            ->when($type !== '', fn ($q) => $q->where('product_type', $type))
            ->when($search !== '', fn ($q) => $this->search($q, $search))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        $counts = ShopOrder::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts['uncredited'] = ShopOrder::uncredited()->count();

        $paidThisMonth = ShopOrder::where('status', 'paid')->where('amount', '>', 0)->where('paid_at', '>=', now()->startOfMonth());

        return view('admin.payments.index', [
            'orders' => $orders,
            'accounts' => Account::whereIn('id', $orders->pluck('account_id')->unique())->pluck('name', 'id'),
            'filter' => $filter, 'type' => $type, 'search' => $search,
            'filters' => self::FILTERS, 'types' => ShopOrder::TYPES, 'counts' => $counts,
            'revenue' => [
                'month' => Shop::money((int) (clone $paidThisMonth)->sum('amount')),
                'monthOrders' => (clone $paidThisMonth)->count(),
                'lastMonth' => Shop::money((int) ShopOrder::where('status', 'paid')
                    ->whereBetween('paid_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->startOfMonth()])->sum('amount')),
                'total' => Shop::money((int) ShopOrder::where('status', 'paid')->sum('amount')),
            ],
            'subscriptions' => ShopSubscription::whereIn('status', ['active', 'trialing', 'past_due'])->latest('id')->get(),
            'subscriptionAccounts' => Account::whereIn('id', ShopSubscription::whereIn('status', ['active', 'trialing', 'past_due'])->pluck('account_id'))->pluck('name', 'id'),
        ]);
    }

    public function show(ShopOrder $order): View
    {
        return view('admin.payments.show', [
            'order' => $order,
            'account' => Account::find($order->account_id),
            'subscription' => $order->stripe_subscription_id ? ShopSubscription::where('stripe_subscription_id', $order->stripe_subscription_id)->first() : null,
            'history' => StaffAuditLog::with('actor')->where('target_type', 'order')->where('target_id', $order->id)->latest('id')->get(),
        ]);
    }

    /** Tenta de novo creditar o que falta do pedido (o mesmo que o comando ot:shop-credit faz para todos). */
    public function credit(ShopOrder $order): RedirectResponse
    {
        if (! $order->awaitingCredit()) {
            return back()->with('status', 'Este pedido não tem nada para creditar.');
        }

        Shop::credit($order);
        $order->refresh();
        StaffAuditLog::record('order.credit', ['type' => 'order', 'id' => $order->id, 'label' => "Pedido #{$order->id}"], null, [
            'coins' => $order->coins_credited_at !== null, 'vip' => $order->vip_credited_at !== null,
        ]);

        return back()->with('status', $order->awaitingCredit()
            ? 'O VIP ainda não foi creditado: a conta está com um personagem no jogo. Ele entra quando a conta sair.'
            : 'Pedido creditado.');
    }

    /** Busca por número do pedido (#12), nome do produto ou conta (número, nome ou e-mail exatos). */
    private function search(Builder $query, string $search): Builder
    {
        $id = ltrim($search, '#');
        $account = AccountLookup::find($search);

        return $query->where(fn ($q) => $q
            ->when(ctype_digit($id), fn ($q) => $q->orWhere('id', (int) $id))
            ->orWhere('product_name', 'like', '%'.addcslashes($search, '%_\\').'%')
            ->when($account, fn ($q) => $q->orWhere('account_id', $account->id)));
    }
}
