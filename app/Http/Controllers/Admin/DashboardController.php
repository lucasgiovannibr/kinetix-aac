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
            'recent' => $can(StaffPermission::AuditView) ? StaffAuditLog::with('actor')->where('action', '!=', 'account.view')->latest('id')->limit(8)->get() : null,
            'latestOrders' => $can(StaffPermission::PaymentsView) ? ShopOrder::where('status', 'paid')->latest('paid_at')->limit(6)->get() : null,
            'orderAccounts' => $can(StaffPermission::PaymentsView)
                ? Account::whereIn('id', ShopOrder::where('status', 'paid')->latest('paid_at')->limit(6)->pluck('account_id'))->pluck('name', 'id')
                : collect(),
        ]);
    }

    /**
     * Números do topo. Todos trazem uma linha de contexto (hint) para os cartões ficarem com a mesma altura.
     *
     * @return list<array{label: string, icon: string, value: string, hint: string, href: ?string, alert: bool}>
     */
    private function kpis(\Closure $can): array
    {
        $db = DB::connection('canary');
        $record = (int) $db->table('server_config')->where('config', 'players_record')->value('value');
        $kpis = [
            ['label' => 'Jogadores online', 'icon' => 'users', 'value' => $this->n($db->table('players_online')->count()),
                'hint' => 'Recorde: '.$this->n($record), 'href' => null, 'alert' => false],
            ['label' => 'Contas criadas no mês', 'icon' => 'user-plus', 'value' => $this->n($db->table('accounts')->where('creation', '>=', now()->startOfMonth()->timestamp)->count()),
                'hint' => $this->n($db->table('accounts')->count()).' no total', 'href' => $can(StaffPermission::PlayersView) ? route('admin.players') : null, 'alert' => false],
        ];

        if ($can(StaffPermission::PaymentsView)) {
            $paid = ShopOrder::where('status', 'paid')->where('amount', '>', 0);
            $month = (clone $paid)->where('paid_at', '>=', now()->startOfMonth());
            $lastMonthCoins = (int) (clone $paid)->whereBetween('paid_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->startOfMonth()])->sum('coins');
            $kpis[] = ['label' => 'Receita do mês', 'icon' => 'trending-up', 'value' => Shop::total($month),
                'hint' => $this->n((clone $month)->count()).' pedidos pagos', 'href' => route('admin.payments'), 'alert' => false];
            $kpis[] = ['label' => 'Coins vendidas no mês', 'icon' => 'coins', 'value' => $this->n((int) (clone $month)->sum('coins')),
                'hint' => 'Mês passado: '.$this->n($lastMonthCoins), 'href' => route('admin.coins'), 'alert' => false];
        }
        if ($can(StaffPermission::BazaarView)) {
            $active = $db->table('character_auctions')->where('status', 1);
            $endingSoon = (clone $active)->whereBetween('end_at', [now()->timestamp, now()->addDay()->timestamp])->count();
            $kpis[] = ['label' => 'Leilões em andamento', 'icon' => 'store', 'value' => $this->n($active->count()),
                'hint' => $this->n($endingSoon).' acabam em 24 h', 'href' => route('admin.bazaar'), 'alert' => false];
        }
        if ($can(StaffPermission::TicketsReply)) {
            $late = Ticket::where('status', 'open')->late()->count();
            $kpis[] = ['label' => 'Tickets aguardando', 'icon' => 'life-buoy', 'value' => $this->n(Ticket::where('status', 'open')->count()),
                'hint' => $late ? $this->n($late).' há mais de 24 h' : 'Nenhum atrasado', 'href' => route('admin.tickets', $late ? ['late' => 1] : []), 'alert' => $late > 0];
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
                'count' => Ticket::where('status', 'open')->late()->count(),
                'href' => route('admin.tickets', ['late' => 1]), 'variant' => 'warning'];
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
