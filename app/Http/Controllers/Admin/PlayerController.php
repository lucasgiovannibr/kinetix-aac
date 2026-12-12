<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\AccountDeletion;
use App\Models\AccountFreeze;
use App\Models\AccountNote;
use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Models\CharacterDeletion;
use App\Models\FraudAlert;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use App\Support\AccountHistory;
use App\Support\AccountLookup;
use App\Support\AccountTimeline;
use App\Support\Bazaar;
use App\Support\CoinLedger;
use App\Support\Punishments;
use App\Support\Shop;
use App\Support\TwoFactor;
use App\Support\Worlds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Contas e Personagens: busca e ficha da conta. Abrir uma ficha fica no log de auditoria
 * (no máximo um registro a cada 10 minutos por membro e conta, para não encher o log com recarregamentos).
 */
class PlayerController extends Controller
{
    /** Abas da ficha da conta. */
    private const TABS = [
        'overview' => 'Resumo', 'history' => 'Histórico', 'characters' => 'Personagens', 'payments' => 'Pagamentos', 'coins' => 'Coins',
        'bazaar' => 'Char Bazaar', 'tickets' => 'Tickets', 'requirements' => 'Pendências', 'support' => 'Suporte', 'security' => 'Segurança',
    ];

    public function index(Request $request): View
    {
        $this->authorizeView();
        $search = mb_substr(trim((string) $request->query('q')), 0, 60);
        $filter = array_key_exists($f = (string) $request->query('filter'), AccountLookup::FILTERS) ? $f : 'all';
        $sort = array_key_exists($o = (string) $request->query('sort'), AccountLookup::SORTS) ? $o : 'recent';

        return view('admin.players.index', [
            'search' => $search,
            'filter' => $filter,
            'sort' => $sort,
            'filters' => AccountLookup::FILTERS,
            'sorts' => AccountLookup::SORTS,
            'accounts' => AccountLookup::search($search, $filter, $sort),
            'overview' => AccountLookup::overview(),
            'isIp' => (bool) filter_var($search, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4),
        ]);
    }

    public function show(Request $request, Account $account): View
    {
        $this->authorizeView();

        if (Cache::add("admin.viewed.{$request->user()->id}.{$account->id}", true, now()->addMinutes(10))) {
            StaffAuditLog::record('account.view', ['type' => 'account', 'id' => $account->id, 'label' => $account->name]);
        }

        $tab = array_key_exists($t = (string) $request->query('tab'), self::TABS) ? $t : 'overview';
        $details = AccountLookup::details($account);

        $data = match ($tab) {
            'history' => $this->history($request, $account),
            'payments' => ['payments' => ShopOrder::where('account_id', $account->id)->latest('id')->paginate(20)->withQueryString()],
            'coins' => ['ledger' => CoinLedger::paginate(['account' => $account->id], 25)],
            'bazaar' => $this->bazaar($account),
            'tickets' => ['allTickets' => Ticket::where('account_id', $account->id)->latest('id')->paginate(20)->withQueryString()],
            'requirements' => $this->requirements($request, $account),
            'support' => $this->support($account, $details),
            'overview' => ['notes' => AccountNote::with('author')->forAccount($account->id)->limit(30)->get(),
                'timeline' => AccountHistory::timeline($account->id),
                'staffActions' => StaffAuditLog::with('actor')->where('target_type', 'account')->where('target_id', $account->id)
                    ->where('action', '!=', 'account.view')->latest('id')->limit(8)->get()],
            default => [],
        };

        $counts = [
            'characters' => $details['characters']->where('deletion', 0)->count(),
            'payments' => ShopOrder::where('account_id', $account->id)->count(),
            'tickets' => Ticket::where('account_id', $account->id)->count(),
            'requirements' => AccountRequirement::pending()->where('account_id', $account->id)->count(),
        ];
        $tabs = collect(self::TABS)->map(fn (string $label, string $key) => [
            'label' => $label,
            'href' => route('admin.players.show', ['account' => $account->id] + ($key === 'overview' ? [] : ['tab' => $key])),
            'count' => $counts[$key] ?? null,
        ])->all();

        return view('admin.players.show', $details + $data + [
            'tab' => $tab,
            'accountModel' => $account,
            'tabs' => $tabs,
            'counts' => $counts,
            'paid' => Shop::total(ShopOrder::where('account_id', $account->id)->where('status', 'paid')),
            'canAdjustCoins' => $request->user()->can(StaffPermission::CoinsManage->value),
            'canSeePayments' => $request->user()->can(StaffPermission::PaymentsView->value),
            'loginAlerts' => FraudAlert::open()->whereIn('rule', FraudAlert::LOGIN_RULES)->where('account_id', $account->id)->latest('id')->limit(5)->get(),
            'pinnedNotes' => $tab === 'overview' ? collect() : AccountNote::with('author')->where('account_id', $account->id)->where('pinned', true)->latest('id')->get(),
            'canSupport' => $request->user()->can(StaffPermission::PlayersSupport->value, Worlds::default()) && ! $details['account']['staff'],
            'canModerate' => $request->user()->can(StaffPermission::PlayersBan->value, Worlds::default()),
            'freeze' => AccountFreeze::with('frozenBy')->active()->where('account_id', $account->id)->latest('id')->first(),
            'freezeHistory' => $tab === 'security' ? AccountFreeze::with(['frozenBy', 'liftedBy'])->where('account_id', $account->id)
                ->whereNotNull('lifted_at')->latest('id')->limit(10)->get() : collect(),
            'punish' => $tab === 'security' ? $this->punish($request, $account, $details) : null,
            'freezeLevels' => AccountFreeze::LEVELS,
            'reviewDays' => AccountFreeze::REVIEW_DAYS,
        ]);
    }

    /**
     * Aba Histórico: tudo o que aconteceu com a conta, filtrado por assunto (?kind=) e por data (?from= e ?to=).
     *
     * @return array<string, mixed>
     */
    private function history(Request $request, Account $account): array
    {
        $kind = array_key_exists($k = (string) $request->query('kind'), AccountTimeline::GROUPS) ? $k : '';
        $dates = validator($request->query(), ['from' => ['date_format:Y-m-d'], 'to' => ['date_format:Y-m-d']])->valid();
        $from = $dates['from'] ?? null;
        $to = $dates['to'] ?? null;

        $timeline = new AccountTimeline($account, $request->user(), $from, $to);
        $counts = $timeline->counts();
        $chips = collect(['' => 'Tudo'] + AccountTimeline::GROUPS)->map(fn (string $label, string $key) => [
            'key' => $key,
            'label' => $label,
            'href' => route('admin.players.show', array_filter(['account' => $account->id, 'tab' => 'history', 'kind' => $key, 'from' => $from, 'to' => $to])),
            'count' => $key === '' ? array_sum($counts) : $counts[$key],
        ])->values()->all();

        return ['history' => [
            'items' => $timeline->paginate($kind),
            'kind' => $kind,
            'from' => $from,
            'to' => $to,
            'chips' => $chips,
            'retentionDays' => (int) config('ot.account_events.days'),
        ]];
    }

    /**
     * Aba Suporte: situação de cada coisa que a equipe pode resolver pelo jogador.
     *
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function support(Account $account, array $details): array
    {
        $deletions = CharacterDeletion::where('account_id', $account->id)->pluck('delete_at', 'player_id');

        return ['support' => [
            'twoFactor' => TwoFactor::method($account->id),
            'gameSessions' => DB::connection('canary')->table('account_sessions')->where('account_id', $account->id)->where('expires', '>', time())->count(),
            'siteSessions' => DB::table(config('session.table', 'sessions'))->where('user_id', $account->id)->count(),
            'accountDeletion' => AccountDeletion::where('account_id', $account->id)->value('delete_at'),
            'characters' => $details['characters']->where('deletion', 0)->values()->map(function ($c) use ($deletions) {
                $c->delete_at = $deletions[$c->id] ?? null;

                return $c;
            }),
            'towns' => DB::connection('canary')->table('towns')->where('posx', '>', 0)->orderBy('name')->pluck('name', 'id')->all(),
        ]];
    }

    /**
     * Aba Segurança: dados dos formulários de banir e de bloquear nome. A duração já vem sugerida pela
     * reincidência; vindo de uma denúncia (?reason=&ticket=), o motivo chega preenchido.
     *
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function punish(Request $request, Account $account, array $details): array
    {
        $reason = (string) $request->query('reason');
        $ticket = (int) $request->query('ticket');

        return [
            'reasons' => Punishments::REASONS,
            'durations' => Punishments::DURATIONS,
            'suggestedDays' => Punishments::suggestedDays($details['banHistory']->count()),
            'reason' => array_key_exists($reason, Punishments::REASONS) ? $reason : null,
            'details' => $ticket ? "Denúncia no ticket #{$ticket}" : null,
            'characters' => $details['characters']->where('deletion', 0)->pluck('name', 'id')->all(),
            'namelocks' => Punishments::namelocks($account->id),
            'ips' => $details['characters']->pluck('ip')->filter()->unique()->values()->all(),
        ];
    }

    /**
     * Aba Pendências: histórico da conta e o formulário de nova pendência. Vindo de um ticket de denúncia
     * (?type=rename_character&player=ID&ticket=ID), o formulário já chega preenchido.
     */
    private function requirements(Request $request, Account $account): array
    {
        return [
            'requirements' => AccountRequirement::with(['creator', 'canceller'])->where('account_id', $account->id)->latest('id')->get(),
            'requirementTypes' => AccountRequirement::TYPES,
            'requirementDueDays' => AccountRequirement::DUE_DAYS,
            'requirementCharacters' => $account->players()->where('deletion', 0)->orderBy('name')->pluck('name', 'id')->all(),
            'prefill' => [
                'type' => array_key_exists($t = (string) $request->query('type'), AccountRequirement::TYPES) ? $t : 'rename_character',
                'player' => (int) $request->query('player') ?: null,
                'ticket' => (int) $request->query('ticket') ?: null,
            ],
        ];
    }

    /** Leilões em que a conta vendeu um personagem e os lances que ela deu. */
    private function bazaar(Account $account): array
    {
        $db = DB::connection('canary');

        return [
            'sold' => Bazaar::query()->where('character_auctions.seller_account_id', $account->id)
                ->orderByDesc('character_auctions.id')->limit(50)->get(),
            'bids' => $db->table('character_auction_bids')
                ->join('character_auctions', 'character_auctions.id', '=', 'character_auction_bids.auction_id')
                ->join('players', 'players.id', '=', 'character_auctions.player_id')
                ->where('character_auction_bids.account_id', $account->id)
                ->orderByDesc('character_auction_bids.id')->limit(50)
                ->get(['character_auction_bids.*', 'players.name', 'character_auctions.status', 'character_auctions.bidder_account_id', 'character_auctions.current_bid']),
        ];
    }

    /** Até o Canary ter `world_id`, todos os personagens estão no mundo principal. */
    private function authorizeView(): void
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());
    }
}
