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
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Pedidos da loja (Stripe e códigos de resgate), assinaturas e receita. */
class PaymentController extends Controller
{
    /** Filtros rápidos da lista: situações do pedido e "Falta creditar". */
    private const FILTERS = ['paid' => 'Pagos', 'pending' => 'Aguardando pagamento', 'uncredited' => 'Falta creditar', 'failed' => 'Falharam', 'expired' => 'Expirados'];

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $orders = $this->filtered($filters)->latest('id')->paginate(30)->withQueryString();

        $counts = ShopOrder::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts['all'] = $counts->sum();
        $counts['uncredited'] = ShopOrder::uncredited()->count();

        $paid = fn () => ShopOrder::where('status', 'paid')->where('amount', '>', 0);
        $monthStart = now()->setTimezone(config('app.timezone'))->startOfMonth();
        $lastMonthStart = $monthStart->copy()->subMonthNoOverflow();
        $main = strtolower((string) config('ot.shop.currency'));
        $monthCents = (int) $paid()->where('currency', $main)->where('paid_at', '>=', $monthStart)->sum('amount');
        // Mesmo trecho do mês passado (do dia 1 até hoje), para comparar sem esperar o mês acabar.
        $lastMonthSoFar = (int) $paid()->where('currency', $main)
            ->whereBetween('paid_at', [$lastMonthStart, $lastMonthStart->copy()->addSeconds(now()->diffInSeconds($monthStart, true))])->sum('amount');
        $monthOrders = $paid()->where('paid_at', '>=', $monthStart)->count();
        $closed = ShopOrder::where('created_at', '>=', now()->subDays(30))->where('amount', '>', 0)->whereIn('status', ['paid', 'failed', 'expired'])
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.payments.index', [
            'orders' => $orders,
            'accounts' => Account::whereIn('id', $orders->pluck('account_id')->unique())->pluck('name', 'id'),
            ...$filters,
            'filters' => self::FILTERS, 'types' => ShopOrder::TYPES, 'counts' => $counts,
            'revenue' => [
                'month' => Shop::total($paid()->where('paid_at', '>=', $monthStart)),
                'monthOrders' => $monthOrders,
                'average' => $monthOrders ? Shop::money(intdiv($monthCents, max(1, $paid()->where('currency', $main)->where('paid_at', '>=', $monthStart)->count()))) : null,
                'change' => $lastMonthSoFar > 0 ? (int) round(($monthCents - $lastMonthSoFar) / $lastMonthSoFar * 100) : null,
                'lastMonth' => Shop::total($paid()->whereBetween('paid_at', [$lastMonthStart, $monthStart])),
                'total' => Shop::total(ShopOrder::where('status', 'paid')),
                'conversion' => $closed->sum() ? (int) round(($closed['paid'] ?? 0) / $closed->sum() * 100) : null,
            ],
            'daily' => Shop::dailyRevenue($main),
            'byType' => $paid()->where('currency', $main)->where('paid_at', '>=', $monthStart)
                ->selectRaw('product_type, count(*) as orders, sum(amount) as cents')->groupBy('product_type')->orderByDesc('cents')->get(),
            'monthCents' => $monthCents,
            'subscriptions' => ShopSubscription::whereIn('status', ['active', 'trialing', 'past_due'])->latest('id')->get(),
            'subscriptionAccounts' => Account::whereIn('id', ShopSubscription::whereIn('status', ['active', 'trialing', 'past_due'])->pluck('account_id'))->pluck('name', 'id'),
        ]);
    }

    /** Planilha (CSV) dos pedidos com os mesmos filtros da lista. */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($this->filters($request))->latest('id');
        $tz = config('app.timezone');

        StaffAuditLog::record('order.export', [], null, array_filter($request->only(['status', 'type', 'search', 'from', 'to'])));

        return response()->streamDownload(function () use ($query, $tz) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: o Excel abre os acentos certos.
            fputcsv($out, ['Pedido', 'Criado em', 'Pago em', 'Conta', 'Produto', 'Tipo', 'Valor', 'Moeda', 'Situação', 'Coins', 'Dias de VIP', 'Creditado'], ';');
            $query->chunk(500, function ($orders) use ($out, $tz) {
                $names = Account::whereIn('id', $orders->pluck('account_id')->unique())->pluck('name', 'id');
                foreach ($orders as $order) {
                    fputcsv($out, [
                        $order->id, $order->created_at->setTimezone($tz)->format('d/m/Y H:i'), $order->paid_at?->setTimezone($tz)->format('d/m/Y H:i'),
                        $names[$order->account_id] ?? '#'.$order->account_id, $order->product_name, ShopOrder::TYPES[$order->product_type] ?? $order->product_type,
                        number_format($order->amount / 100, 2, ',', ''), strtoupper($order->currency), ShopOrder::STATUSES[$order->status] ?? $order->status,
                        $order->coins, $order->vip_days, $order->status !== 'paid' ? '' : ($order->awaitingCredit() ? 'Não' : 'Sim'),
                    ], ';');
                }
            });
            fclose($out);
        }, 'pedidos-'.now()->setTimezone($tz)->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(ShopOrder $order): View
    {
        return view('admin.payments.show', [
            'order' => $order,
            'otherOrders' => ShopOrder::where('account_id', $order->account_id)->whereKeyNot($order->id)->latest('id')->limit(6)->get(),
            'accountTotal' => Shop::total(ShopOrder::where('account_id', $order->account_id)->where('status', 'paid')),
            'stripeUrl' => str_starts_with((string) config('services.stripe.secret'), 'sk_test') ? 'https://dashboard.stripe.com/test' : 'https://dashboard.stripe.com',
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

    /**
     * Filtros da lista vindos da URL (situação, tipo, busca e período de criação).
     *
     * @return array{filter: string, type: string, search: string, from: ?string, to: ?string}
     */
    private function filters(Request $request): array
    {
        $date = fn (string $key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d = (string) $request->query($key)) ? $d : null;

        return [
            'filter' => array_key_exists($f = (string) $request->query('status'), self::FILTERS) ? $f : '',
            'type' => array_key_exists($t = (string) $request->query('type'), ShopOrder::TYPES) ? $t : '',
            'search' => mb_substr(trim((string) $request->query('search')), 0, 60),
            'from' => $date('from'),
            'to' => $date('to'),
        ];
    }

    /**
     * @param  array{filter: string, type: string, search: string, from: ?string, to: ?string}  $f
     * @return Builder<ShopOrder>
     */
    private function filtered(array $f): Builder
    {
        $tz = config('app.timezone');

        return ShopOrder::query()
            ->when($f['filter'] === 'uncredited', fn ($q) => $q->uncredited())
            ->when($f['filter'] !== '' && $f['filter'] !== 'uncredited', fn ($q) => $q->where('status', $f['filter']))
            ->when($f['type'] !== '', fn ($q) => $q->where('product_type', $f['type']))
            ->when($f['search'] !== '', fn ($q) => $this->search($q, $f['search']))
            ->when($f['from'], fn ($q) => $q->where('created_at', '>=', Carbon::parse($f['from'], $tz)->startOfDay()))
            ->when($f['to'], fn ($q) => $q->where('created_at', '<=', Carbon::parse($f['to'], $tz)->endOfDay()));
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
