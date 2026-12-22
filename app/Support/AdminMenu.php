<?php

namespace App\Support;

use App\Enums\StaffPermission;
use App\Models\AccountFreeze;
use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Models\CoinApproval;
use App\Models\FraudAlert;
use App\Models\KnownIssue;
use App\Models\ShopOrder;
use App\Models\Ticket;
use App\Models\TutorApplication;
use App\Models\TwitchPartnerApplication;
use Illuminate\Support\Facades\Route;

/**
 * Menu lateral do painel da equipe, agrupado por área. Cada item só aparece para quem tem a permissão dele;
 * grupo sem item visível some. Item cuja rota ainda não existe aparece como "Em breve". Alguns itens mostram
 * um contador do que espera a equipe (mundos fora do ar, tickets sem resposta, pagamentos sem crédito, parceiros para avaliar, congelamentos com a revisão vencida, pendências vencidas, alertas de fraude).
 */
class AdminMenu
{
    /** grupo => [[rótulo, ícone, rota, permissão ou null, contador ou null]] */
    private const ITEMS = [
        'Visão geral' => [
            ['Painel', 'layout-dashboard', 'admin.dashboard', null, null],
            ['Saúde dos mundos', 'activity', 'admin.worlds', null, 'worlds'],
        ],
        'Jogadores' => [
            ['Contas', 'user-search', 'admin.players', StaffPermission::PlayersView, null],
            ['Contas congeladas', 'snowflake', 'admin.freezes', StaffPermission::PlayersBan, 'freezes'],
            ['Pendências', 'list-checks', 'admin.requirements', StaffPermission::PlayersView, 'requirements'],
            ['Busca de itens', 'package-search', 'admin.items', StaffPermission::PlayersView, null],
            ['Casas', 'house', 'admin.houses', StaffPermission::PlayersView, null],
            ['Guildas', 'shield', 'admin.guilds', StaffPermission::PlayersView, null],
            ['Banimentos', 'gavel', 'admin.bans', StaffPermission::PlayersBan, null],
            ['Nomes proibidos', 'shield-ban', 'admin.names', StaffPermission::PlayersBan, null],
        ],
        'Financeiro' => [
            ['Pagamentos', 'receipt', 'admin.payments', StaffPermission::PaymentsView, 'uncredited'],
            ['Relatórios do negócio', 'chart-line', 'admin.business', StaffPermission::PaymentsView, null],
            ['Coins', 'coins', 'admin.coins', StaffPermission::PaymentsView, null],
            ['Aprovações de coins', 'badge-check', 'admin.coins.approvals', StaffPermission::PaymentsView, 'coinApprovals'],
            ['Economia', 'chart-line', 'admin.economy', StaffPermission::PaymentsView, null],
            ['Antifraude', 'shield-alert', 'admin.fraud', StaffPermission::PaymentsView, 'fraud'],
            ['Códigos', 'ticket', 'admin.codes', StaffPermission::CodesManage, null],
        ],
        'Mercado' => [
            ['Char Bazaar', 'store', 'admin.bazaar', StaffPermission::BazaarView, null],
        ],
        'Conteúdo' => [
            ['Notícias', 'newspaper', 'admin.news', StaffPermission::NewsManage, null],
            ['Changelog', 'scroll-text', 'admin.changelog', StaffPermission::NewsManage, null],
            ['Agenda', 'calendar-clock', 'admin.schedule', StaffPermission::NewsManage, null],
            ['Avisos do site', 'megaphone', 'admin.notices', StaffPermission::NewsManage, null],
            ['Enquetes', 'vote', 'admin.polls', StaffPermission::PollsManage, null],
        ],
        'Suporte' => [
            ['Tickets', 'life-buoy', 'admin.tickets', StaffPermission::TicketsReply, 'tickets'],
            ['Fila de denúncias', 'flag', 'admin.reports', StaffPermission::TicketsReply, 'reports'],
            ['Mensagens prontas', 'message-square-text', 'admin.ticket-replies', StaffPermission::TicketsReply, null],
            ['Problemas conhecidos', 'triangle-alert', 'admin.known-issues', StaffPermission::TicketsReply, 'issues'],
            ['Erros do client', 'bug', 'admin.crash-reports', StaffPermission::TicketsReply, null],
            ['Desempenho do suporte', 'timer', 'admin.support.performance', StaffPermission::AuditView, null],
            ['Tutores', 'graduation-cap', 'admin.tutors', StaffPermission::PartnersManage, 'tutors'],
            ['Parceiros Twitch', 'twitch', 'admin.partners', StaffPermission::PartnersManage, 'partners'],
        ],
        'Sistema' => [
            ['Equipe', 'shield-user', 'admin.staff', StaffPermission::StaffManage, null],
            ['Log de auditoria', 'scroll-text', 'admin.audit', StaffPermission::AuditView, null],
            ['Alertas no Discord', 'bell-ring', 'admin.alerts', StaffPermission::StaffManage, null],
        ],
    ];

    /**
     * @return array<string, list<array{label: string, icon: string, href: ?string, active: bool, count: ?int}>>
     */
    public static function for(Account $account): array
    {
        $current = (string) Route::currentRouteName();
        $groups = [];
        $activeRoute = self::activeRoute($current);

        foreach (self::ITEMS as $group => $items) {
            foreach ($items as [$label, $icon, $route, $permission, $counter]) {
                if ($permission !== null && ! $account->staffMember?->grants($permission)) {
                    continue;
                }
                $exists = Route::has($route);
                $groups[$group][] = [
                    'label' => $label,
                    'icon' => $icon,
                    'href' => $exists ? route($route) : null,
                    'active' => $exists && $route === $activeRoute,
                    'count' => $exists && $counter !== null ? (self::count($counter) ?: null) : null,
                ];
            }
        }

        return $groups;
    }

    /**
     * Item do menu da tela atual: a rota igual, ou a mais longa de que ela é filha (admin.coins.approvals marca
     * "Aprovações de coins", não "Coins"; admin.players.show marca "Contas").
     */
    private static function activeRoute(string $current): ?string
    {
        $routes = array_merge(...array_map(fn (array $items) => array_column($items, 2), array_values(self::ITEMS)));
        $matches = array_filter($routes, fn (string $route) => $current === $route || str_starts_with($current, $route.'.'));
        usort($matches, fn (string $a, string $b) => strlen($b) <=> strlen($a));

        return $matches[0] ?? null;
    }

    /** O que está esperando a equipe em cada item com contador. */
    public static function count(string $counter): int
    {
        return match ($counter) {
            'tickets' => Ticket::where('status', 'open')->count(),
            'uncredited' => ShopOrder::uncredited()->count(),
            'partners' => TwitchPartnerApplication::where('status', 'pending')->count(),
            'tutors' => TutorApplication::where('status', 'pending')->count(),
            'issues' => KnownIssue::open()->count(),
            'reports' => ReportQueue::hotCount((int) config('ot.tickets.report_hot')),
            'freezes' => AccountFreeze::dueForReview()->count(),
            'requirements' => AccountRequirement::overdue()->count(),
            'fraud' => FraudAlert::open()->count(),
            'worlds' => WorldHealth::down()->count(),
            'coinApprovals' => CoinApproval::pending()->count(),
            default => 0,
        };
    }
}
