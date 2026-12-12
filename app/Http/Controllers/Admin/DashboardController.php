<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\AccountFreeze;
use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Models\CoinApproval;
use App\Models\FraudAlert;
use App\Models\GameCode;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\TwitchPartnerApplication;
use App\Support\AccountLookup;
use App\Support\CanaryWorld;
use App\Support\ReportQueue;
use App\Support\Shop;
use App\Support\World;
use App\Support\WorldHealth;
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

        $hour = (int) now()->setTimezone(config('app.timezone'))->format('G');
        $currency = strtolower((string) config('ot.shop.currency'));

        return view('admin.dashboard', [
            'greeting' => $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite'),
            'member' => $member,
            'mine' => [
                'today' => StaffAuditLog::where('account_id', $user->id)->where('created_at', '>=', today())->count(),
                'month' => StaffAuditLog::where('account_id', $user->id)->where('created_at', '>=', now()->subDays(30))->count(),
                'tickets' => $can(StaffPermission::TicketsReply) ? Ticket::where('status', 'open')->where('assigned_to', $user->id)->count() : null,
            ],
            'shortcuts' => $this->shortcuts($can),
            'revenueDaily' => $can(StaffPermission::PaymentsView) ? Shop::dailyRevenue($currency) : null,
            'currency' => $currency,
            'accountsDaily' => $can(StaffPermission::PlayersView) ? AccountLookup::overview()['daily'] : null,
            'onlinePlayers' => DB::connection('canary')->table('players_online')
                ->join('players', 'players.id', '=', 'players_online.player_id')
                ->orderByDesc('players.level')->limit(8)
                ->get(['players.name', 'players.level', 'players.vocation', 'players.account_id']),
            'worlds' => $worlds,
            'permissions' => array_map(fn (StaffPermission $p) => $p->label(), $member->grantedPermissions()),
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
            $late = Ticket::visibleTo(auth()->user())->where('status', 'open')->late()->count();
            $kpis[] = ['label' => 'Tickets aguardando', 'icon' => 'life-buoy', 'value' => $this->n(Ticket::visibleTo(auth()->user())->where('status', 'open')->count()),
                'hint' => $late ? $this->n($late).' fora do prazo' : 'Nenhum atrasado', 'href' => route('admin.tickets', $late ? ['late' => 1] : []), 'alert' => $late > 0];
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

        foreach (WorldHealth::down() as $down) {
            $items[] = ['label' => "{$down['world']->name} fora do ar desde ".$down['since']->format('d/m H:i'), 'icon' => 'server-crash', 'count' => 1,
                'href' => route('admin.worlds', ['world' => $down['world']->slug]), 'variant' => 'danger'];
        }
        if ($can(StaffPermission::CoinsManage)) {
            $items[] = ['label' => 'Ajustes de coins esperando aprovação', 'icon' => 'badge-check', 'count' => CoinApproval::pending()->count(),
                'href' => route('admin.coins.approvals'), 'variant' => 'warning'];
        }
        if ($can(StaffPermission::PaymentsView)) {
            $items[] = ['label' => 'Alertas de fraude em aberto', 'icon' => 'shield-alert', 'count' => FraudAlert::open()->count(),
                'href' => route('admin.fraud'), 'variant' => 'danger'];
        }
        if ($can(StaffPermission::PaymentsView)) {
            $items[] = ['label' => 'Pedidos pagos sem crédito', 'icon' => 'receipt', 'count' => ShopOrder::uncredited()->count(),
                'href' => route('admin.payments', ['status' => 'uncredited']), 'variant' => 'danger'];
        }
        if ($can(StaffPermission::TicketsReply)) {
            $hot = (int) config('ot.tickets.report_hot');
            $items[] = ['label' => "Personagens com {$hot} ou mais denúncias em aberto", 'icon' => 'flag',
                'count' => ReportQueue::hotCount($hot), 'href' => route('admin.reports'), 'variant' => 'danger'];
        }
        if ($can(StaffPermission::TicketsReply)) {
            $items[] = ['label' => 'Tickets fora do prazo de resposta', 'icon' => 'life-buoy',
                'count' => Ticket::visibleTo(auth()->user())->where('status', 'open')->late()->count(),
                'href' => route('admin.tickets', ['late' => 1]), 'variant' => 'warning'];
        }
        if ($can(StaffPermission::BazaarView)) {
            $items[] = ['label' => 'Leilões travados em Processando', 'icon' => 'store',
                'count' => DB::connection('canary')->table('character_auctions')->where('status', 2)->where('end_at', '<', now()->subDay()->timestamp)->count(),
                'href' => route('admin.bazaar', ['status' => 'processing']), 'variant' => 'warning'];
        }
        if ($can(StaffPermission::PlayersView)) {
            $items[] = ['label' => 'Pendências na conta com o prazo vencido', 'icon' => 'list-checks', 'count' => AccountRequirement::overdue()->count(),
                'href' => route('admin.requirements', ['filter' => 'overdue']), 'variant' => 'info'];
        }
        if ($can(StaffPermission::PlayersBan)) {
            $items[] = ['label' => 'Contas congeladas com a revisão vencida', 'icon' => 'snowflake', 'count' => AccountFreeze::dueForReview()->count(),
                'href' => route('admin.freezes', ['filter' => 'due']), 'variant' => 'warning'];
        }
        if ($can(StaffPermission::TicketsReply)) {
            $items[] = ['label' => 'Tickets abertos sem responsável', 'icon' => 'user-round-x',
                'count' => Ticket::visibleTo(auth()->user())->where('status', 'open')->whereNull('assigned_to')->count(),
                'href' => route('admin.tickets', ['owner' => 'none']), 'variant' => 'info'];
        }
        if ($can(StaffPermission::CodesManage)) {
            $items[] = ['label' => 'Códigos de resgate que vencem em 7 dias', 'icon' => 'ticket',
                'count' => GameCode::whereColumn('uses', '<', 'max_uses')->whereBetween('expires_at', [now(), now()->addDays(7)])->count(),
                'href' => route('admin.codes'), 'variant' => 'info'];
        }
        if ($can(StaffPermission::StaffManage) && config('ot.admin.require_two_factor')) {
            $items[] = ['label' => 'Membros da equipe sem verificação em 2 etapas', 'icon' => 'shield-alert',
                'count' => StaffMember::whereNotIn('account_id', DB::table('account_two_factor')->select('account_id'))->count(),
                'href' => route('admin.staff'), 'variant' => 'warning'];
        }
        if ($can(StaffPermission::PartnersManage)) {
            $items[] = ['label' => 'Parceiros da Twitch para avaliar', 'icon' => 'twitch', 'count' => TwitchPartnerApplication::where('status', 'pending')->count(),
                'href' => route('admin.partners'), 'variant' => 'info'];
        }

        return $items;
    }

    /**
     * Atalhos para o que a equipe mais faz, só os que o cargo permite.
     *
     * @return list<array{label: string, icon: string, href: string}>
     */
    private function shortcuts(\Closure $can): array
    {
        return collect([
            [StaffPermission::TicketsReply, 'Responder tickets', 'life-buoy', route('admin.tickets')],
            [StaffPermission::NewsManage, 'Nova notícia', 'newspaper', route('admin.news.create')],
            [StaffPermission::PollsManage, 'Nova enquete', 'vote', route('admin.polls.create')],
            [StaffPermission::CodesManage, 'Criar código', 'ticket', route('admin.codes')],
            [StaffPermission::CoinsManage, 'Ajustar coins', 'coins', route('admin.coins')],
            [StaffPermission::PaymentsView, 'Pagamentos', 'receipt', route('admin.payments')],
        ])->filter(fn (array $s) => $can($s[0]))
            ->map(fn (array $s) => ['label' => $s[1], 'icon' => $s[2], 'href' => $s[3]])
            ->values()->all();
    }

    private function n(int $value): string
    {
        return number_format($value, 0, ',', '.');
    }
}
