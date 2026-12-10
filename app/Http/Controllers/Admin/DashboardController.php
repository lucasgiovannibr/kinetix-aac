<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use App\Models\TwitchPartnerApplication;
use App\Support\CanaryWorld;
use App\Support\Shop;
use App\Support\World;
use App\Support\WorldInfo;
use App\Support\Worlds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Página inicial do painel: números do servidor, o que precisa de atenção da equipe, mundos e últimas ações.
 * Cada número e cada aviso só aparece para quem tem a permissão da área.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $member = $user->staffMember;
        $can = fn (StaffPermission $p) => $user->can($p->value);

        $worlds = Worlds::all()->map(fn (World $world) => [
            'name' => $world->name,
            'slug' => $world->slug,
            'id' => $world->id,
            'address' => "{$world->host}:{$world->port}",
            'pvp' => CanaryWorld::pvpTypeName($world),
            'up' => WorldInfo::serverUp($world),
        ]);

        return view('admin.dashboard', [
            'member' => $member,
            'worlds' => $worlds,
            'permissions' => array_map(fn (StaffPermission $p) => $p->label(), $member->role->permissions()),
            'kpis' => $this->kpis($can),
            'attention' => $this->attention($can),
            'recent' => $can(StaffPermission::AuditView) ? StaffAuditLog::with('actor')->latest('id')->limit(8)->get() : null,
            'latestOrders' => $can(StaffPermission::PaymentsView) ? ShopOrder::where('status', 'paid')->latest('paid_at')->limit(6)->get() : null,
            'orderAccounts' => $can(StaffPermission::PaymentsView)
                ? Account::whereIn('id', ShopOrder::where('status', 'paid')->latest('paid_at')->limit(6)->pluck('account_id'))->pluck('name', 'id')
                : collect(),
        ]);
    }

    /**
     * Números do topo.
     *
     * @return list<array{label: string, icon: string, value: string, hint: ?string, href: ?string}>
     */
    private function kpis(\Closure $can): array
    {
        $db = DB::connection('canary');
        $kpis = [
            ['label' => 'Jogadores online', 'icon' => 'users', 'value' => $this->n($db->table('players_online')->count()), 'hint' => null, 'href' => null],
            ['label' => 'Contas criadas no mês', 'icon' => 'user-plus', 'value' => $this->n($db->table('accounts')->where('creation', '>=', now()->startOfMonth()->timestamp)->count()),
                'hint' => $this->n($db->table('accounts')->count()).' no total', 'href' => $can(StaffPermission::PlayersView) ? route('admin.players') : null],
        ];

        if ($can(StaffPermission::PaymentsView)) {
            $month = ShopOrder::where('status', 'paid')->where('amount', '>', 0)->where('paid_at', '>=', now()->startOfMonth());
            $kpis[] = ['label' => 'Receita do mês', 'icon' => 'trending-up', 'value' => Shop::money((int) (clone $month)->sum('amount')),
                'hint' => $this->n((clone $month)->count()).' pedidos pagos', 'href' => route('admin.payments')];
            $kpis[] = ['label' => 'Coins vendidas no mês', 'icon' => 'coins', 'value' => $this->n((int) (clone $month)->sum('coins')), 'hint' => null, 'href' => route('admin.coins')];
        }
        if ($can(StaffPermission::BazaarView)) {
            $kpis[] = ['label' => 'Leilões em andamento', 'icon' => 'store', 'value' => $this->n($db->table('character_auctions')->where('status', 1)->count()),
                'hint' => null, 'href' => route('admin.bazaar')];
        }
        if ($can(StaffPermission::TicketsReply)) {
            $kpis[] = ['label' => 'Tickets aguardando', 'icon' => 'life-buoy', 'value' => $this->n(Ticket::where('status', 'open')->count()), 'hint' => null, 'href' => route('admin.tickets')];
        }

        return $kpis;
    }

    /**
     * O que está parado esperando a equipe.
     *
     * @return list<array{label: string, icon: string, count: int, href: string, variant: string}>
     */
    private function attention(\Closure $can): array
    {
        $items = [];

        if ($can(StaffPermission::PaymentsView)) {
            $items[] = ['label' => 'Pedidos pagos sem crédito', 'icon' => 'receipt', 'count' => ShopOrder::uncredited()->count(),
                'href' => route('admin.payments', ['status' => 'uncredited']), 'variant' => 'danger'];
        }
        if ($can(StaffPermission::TicketsReply)) {
            $items[] = ['label' => 'Tickets esperando há mais de 24 horas', 'icon' => 'life-buoy',
                'count' => Ticket::where('status', 'open')->where('last_reply_at', '<', now()->subDay())->count(),
                'href' => route('admin.tickets'), 'variant' => 'warning'];
        }
        if ($can(StaffPermission::BazaarView)) {
            $items[] = ['label' => 'Leilões travados em Processando', 'icon' => 'store',
                'count' => DB::connection('canary')->table('character_auctions')->where('status', 2)->where('end_at', '<', now()->subDay()->timestamp)->count(),
                'href' => route('admin.bazaar', ['status' => 'processing']), 'variant' => 'warning'];
        }
        if ($can(StaffPermission::PartnersManage)) {
            $items[] = ['label' => 'Parceiros da Twitch para avaliar', 'icon' => 'twitch', 'count' => TwitchPartnerApplication::where('status', 'pending')->count(),
                'href' => route('admin.partners'), 'variant' => 'info'];
        }

        return $items;
    }

    private function n(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
