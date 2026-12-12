<?php

namespace App\Support;

use App\Enums\StaffPermission;
use App\Models\AccountEvent;
use App\Models\AccountNote;
use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Models\ShopOrder;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use Closure;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Histórico completo de uma conta numa linha do tempo só: acessos, segurança, compras, coins, personagens, punições,
 * atendimento e ações da equipe. Junta tabelas do site e do jogo, sempre do mais novo para o mais antigo.
 *
 * Cada fonte sabe contar e devolver os seus N registros mais novos. Para montar a página P basta pedir a cada uma
 * os P × PER_PAGE mais novos, juntar e cortar: o resultado é exato sem ler o histórico inteiro.
 */
class AccountTimeline
{
    /** Assuntos do filtro. */
    public const GROUPS = [
        'access' => 'Acessos', 'security' => 'Segurança', 'money' => 'Compras e coins', 'characters' => 'Personagens',
        'punishments' => 'Punições', 'support' => 'Atendimento', 'staff' => 'Outras ações da equipe',
    ];

    public const PER_PAGE = 30;

    /** Ações da equipe => assunto. As que não estão aqui (nem em AUDIT_SKIP) ficam em "Outras ações da equipe". */
    private const AUDIT_GROUPS = [
        'security' => ['account.sessions_end', 'account.password_reset', 'account.2fa_disable', 'account.email_change', 'account.deletion_cancel'],
        'money' => ['coins.adjust', 'coins.request', 'coins.reject', 'coins.cancel'],
        'characters' => ['players.rename', 'players.temple', 'players.deletion_cancel', 'items.restore', 'items.undo'],
        'punishments' => ['players.ban', 'players.unban', 'players.namelock', 'players.unnamelock', 'account.freeze', 'account.unfreeze', 'report.resolve'],
        'support' => ['requirement.cancel', 'note.delete'],
    ];

    /** Ações que já aparecem por outra fonte (nota, pendência, ajuste aprovado) ou que não mudam nada na conta. */
    private const AUDIT_SKIP = ['account.view', 'note.create', 'requirement.create', 'coins.approve'];

    /** Ícone e cor das ações da equipe; o resto usa o ícone do assunto. */
    private const AUDIT_STYLE = [
        'players.ban' => ['gavel', 'danger'], 'players.unban' => ['lock-open', 'success'],
        'players.namelock' => ['pencil-off', 'warning'], 'players.unnamelock' => ['pencil', 'success'],
        'account.freeze' => ['snowflake', 'info'], 'account.unfreeze' => ['lock-open', 'success'],
        'report.resolve' => ['flag', 'neutral'], 'account.email_change' => ['mail', 'warning'],
        'account.2fa_disable' => ['shield-off', 'warning'], 'account.password_reset' => ['key-round', 'warning'],
        'coins.adjust' => ['coins', 'gold'],
    ];

    private const GROUP_ICONS = ['security' => 'shield', 'money' => 'coins', 'characters' => 'user-round', 'punishments' => 'gavel', 'support' => 'life-buoy', 'staff' => 'user-cog'];

    private ?Carbon $from;

    private ?Carbon $to;

    /** @var list<array{group: string, count: Closure(): int, newest: Closure(int): Collection}> */
    private array $sources;

    /** @var array<string, int>|null */
    private ?array $counts = null;

    /**
     * @param  Account  $viewer  quem está vendo: só recebe links e tickets que pode abrir
     * @param  ?string  $from  Y-m-d
     * @param  ?string  $to  Y-m-d
     */
    public function __construct(private readonly Account $account, private readonly Account $viewer, ?string $from = null, ?string $to = null)
    {
        $tz = config('app.timezone');
        $this->from = $from ? Carbon::parse($from, $tz)->startOfDay() : null;
        $this->to = $to ? Carbon::parse($to, $tz)->endOfDay() : null;
        $this->sources = [
            ...$this->playerEvents(), $this->creation(), $this->gameLogins(),
            $this->orders(), $this->disputes(), $this->coins(),
            $this->deletedCharacters(), $this->listedAuctions(), $this->soldAuctions(),
            $this->discipline(), $this->tickets(), $this->notes(), $this->requirements(), $this->resolvedRequirements(),
            ...$this->staffActions(),
        ];
    }

    /** @return array<string, int> registros de cada assunto, no período escolhido */
    public function counts(): array
    {
        return $this->counts ??= array_reduce($this->sources, function (array $counts, array $source) {
            $counts[$source['group']] += $source['count']();

            return $counts;
        }, array_fill_keys(array_keys(self::GROUPS), 0));
    }

    /**
     * @param  string  $group  chave de GROUPS, ou vazio para tudo
     * @return LengthAwarePaginator<int, object{date: ?Carbon, icon: string, variant: string, title: string, detail: ?string, by: ?string, ip: ?string, agent: ?string, url: ?string, link: ?string}>
     */
    public function paginate(string $group = ''): LengthAwarePaginator
    {
        $total = $group === '' ? array_sum($this->counts()) : $this->counts()[$group];
        $page = min(Paginator::resolveCurrentPage(), max(1, (int) ceil($total / self::PER_PAGE)));
        $needed = $page * self::PER_PAGE;

        $items = collect($this->sources)
            ->when($group !== '', fn (Collection $sources) => $sources->where('group', $group))
            ->flatMap(fn (array $source) => $source['newest']($needed))
            ->sortByDesc(fn (object $item) => $item->date?->getTimestamp() ?? 0)
            ->slice($needed - self::PER_PAGE, self::PER_PAGE)->values();

        return (new LengthAwarePaginator($items, $total, self::PER_PAGE, $page, ['path' => Paginator::resolveCurrentPath()]))->withQueryString();
    }

    // ------------------------------------------------------------ fontes

    /** O que o próprio jogador fez no acesso da conta. */
    private function playerEvents(): array
    {
        return array_map(fn (string $group) => $this->source($group,
            AccountEvent::where('account_id', $this->account->id)->whereIn('type', AccountEvent::typesOf($group)), 'created_at',
            function (AccountEvent $event) {
                [$title, $icon, $variant] = AccountEvent::TYPES[$event->type];

                return $this->item($event->created_at, $icon, $variant, $title, $event->detail, ip: $event->ip,
                    // O client do jogo não diz o sistema: o texto só vale para navegador.
                    agent: implode(' · ', array_filter([
                        $event->country ? LoginDetector::countryName($event->country) : null,
                        $event->user_agent && $event->type !== 'game_login' ? UserAgent::describe($event->user_agent) : null,
                    ])) ?: null);
            }), ['access', 'security', 'characters']);
    }

    /** Contas antigas não têm o evento "register": a data vem do jogo. */
    private function creation(): array
    {
        $known = AccountEvent::where('account_id', $this->account->id)->where('type', 'register')->exists();

        return $this->fixed('security', collect($known || $this->account->creation <= 0 ? [] : [
            $this->item($this->gameDate($this->account->creation), 'user-plus', 'success', 'Conta criada'),
        ]));
    }

    /** O jogo só guarda a última entrada de cada personagem. */
    private function gameLogins(): array
    {
        return $this->source('access', $this->canary('players')->where('account_id', $this->account->id)->where('lastlogin', '>', 0), 'lastlogin',
            fn (object $p) => $this->item($this->gameDate($p->lastlogin), 'swords', 'neutral', "Última entrada no jogo com {$p->name}", ip: AccountLookup::ip((int) $p->lastip)), unix: true);
    }

    private function orders(): array
    {
        return $this->source('money', ShopOrder::where('account_id', $this->account->id), DB::raw('COALESCE(paid_at, created_at)'),
            fn (ShopOrder $o) => $this->item($o->paid_at ?? $o->created_at, 'shopping-cart', ShopOrder::STATUS_VARIANTS[$o->status] ?? 'neutral',
                "Compra: {$o->product_name}", Shop::money((int) $o->amount, $o->currency).' · '.(ShopOrder::STATUSES[$o->status] ?? $o->status),
                url: $this->orderUrl($o), link: "Pedido {$o->id}"));
    }

    private function disputes(): array
    {
        return $this->source('money', ShopOrder::where('account_id', $this->account->id)->whereNotNull('disputed_at'), 'disputed_at',
            fn (ShopOrder $o) => $this->item($o->disputed_at, 'credit-card', 'danger', "Pagamento contestado no cartão: {$o->product_name}",
                Shop::money((int) $o->amount, $o->currency), url: $this->orderUrl($o), link: "Pedido {$o->id}"));
    }

    /** Extrato do jogo, sem os ajustes da equipe (eles vêm do log, que diz quem fez). */
    private function coins(): array
    {
        $query = $this->canary('coins_transactions')->where('account_id', $this->account->id)
            ->where(fn ($q) => $q->whereNull('description')->orWhere('description', 'not like', CoinLedger::SOURCES['staff'][1]));

        return $this->source('money', $query, 'timestamp', function (object $t) {
            $received = (int) $t->type === 1;
            $kind = [2 => 'tournament coins', 3 => 'coins transferíveis'][(int) $t->coin_type] ?? 'coins';

            return $this->item(Carbon::parse($t->timestamp, config('app.timezone')), 'coins', $received ? 'success' : 'neutral',
                ($received ? 'Recebeu ' : 'Gastou ').DisplayNumber::format($t->amount)." {$kind}", $t->description);
        });
    }

    private function deletedCharacters(): array
    {
        return $this->source('characters', $this->canary('players')->where('account_id', $this->account->id)->where('deletion', '>', 1), 'deletion',
            fn (object $p) => $this->item($this->gameDate($p->deletion), 'user-x', 'danger', "Personagem excluído: {$p->name}", "Level {$p->level}"), unix: true);
    }

    private function listedAuctions(): array
    {
        return $this->source('characters', $this->auctions()->where('character_auctions.seller_account_id', $this->account->id), 'character_auctions.created_at',
            fn (object $a) => $this->item($this->gameDate($a->created_at), 'gavel', 'neutral', "Colocou {$a->name} no Char Bazaar",
                'Lance inicial: '.DisplayNumber::format($a->start_bid).' coins · '.(Bazaar::STATUS_LABELS[(int) $a->status] ?? '')), unix: true);
    }

    /** Vendas e compras concluídas (status 3 com comprador). */
    private function soldAuctions(): array
    {
        $id = $this->account->id;
        $query = $this->auctions()->where('character_auctions.status', 3)->where('character_auctions.finished_at', '>', 0)->whereNotNull('character_auctions.bidder_account_id')
            ->where(fn ($q) => $q->where('character_auctions.seller_account_id', $id)->orWhere('character_auctions.bidder_account_id', $id));

        return $this->source('characters', $query, 'character_auctions.finished_at', function (object $a) use ($id) {
            $sold = (int) $a->seller_account_id === $id;

            return $this->item($this->gameDate($a->finished_at), 'handshake', 'gold', ($sold ? 'Vendeu' : 'Comprou')." {$a->name} no Char Bazaar", DisplayNumber::format($a->current_bid).' coins',
                url: route('admin.players.show', $sold ? $a->bidder_account_id : $a->seller_account_id), link: $sold ? 'Conta de quem comprou' : 'Conta de quem vendeu');
        }, unix: true);
    }

    /**
     * Histórico disciplinar, menos o que o log da equipe já conta com mais detalhe. Do jogo sobram os banimentos e
     * bloqueios de nome feitos por comando, que não passam pelo painel.
     */
    private function discipline(): array
    {
        $logged = StaffAuditLog::where('target_type', 'account')->where('target_id', $this->account->id)
            ->whereIn('action', ['players.ban', 'players.namelock'])->get(['action', 'created_at'])
            ->map(fn (StaffAuditLog $log) => [$log->action === 'players.ban' ? 'ban' : 'namelock', $log->created_at->getTimestamp()]);

        return $this->fixed('punishments', AccountHistory::timeline($this->account->id)
            ->reject(fn (object $i) => in_array($i->kind, ['freeze', 'report'], true)
                || $logged->contains(fn (array $log) => $log[0] === $i->kind && $i->date && abs($log[1] - $i->date->getTimestamp()) <= 60))
            ->map(fn (object $i) => $this->item($i->date, $i->icon, $i->variant, $i->title, $i->detail, $i->by)));
    }

    private function tickets(): array
    {
        return $this->source('support', Ticket::where('account_id', $this->account->id)->visibleTo($this->viewer), 'created_at',
            fn (Ticket $t) => $this->item($t->created_at, 'life-buoy', 'info', "Abriu um ticket: {$t->subject}", $t->categoryLabel().' · '.$t->statusLabel(),
                url: $this->viewerCan(StaffPermission::TicketsReply) ? route('admin.tickets.show', $t) : null, link: "Ticket #{$t->id}"));
    }

    private function notes(): array
    {
        return $this->source('support', AccountNote::with('author')->where('account_id', $this->account->id), 'created_at',
            fn (AccountNote $n) => $this->item($n->created_at, 'notebook-pen', 'neutral', 'Nota interna da equipe', $n->body, $n->author?->name));
    }

    /** Advertências ficam em Punições, a não ser as canceladas (que o histórico disciplinar não conta). */
    private function requirements(): array
    {
        return $this->source('support', $this->requirementQuery()->with('creator'), 'created_at',
            fn (AccountRequirement $r) => $this->item($r->created_at, $r->typeIcon(), $r->statusVariant(),
                "Pendência pedida: {$r->typeLabel()}".($r->player_name ? " ({$r->player_name})" : '').' · '.mb_strtolower($r->statusLabel()), $r->message, $r->creator?->name));
    }

    private function resolvedRequirements(): array
    {
        return $this->source('support', $this->requirementQuery()->where('status', 'done')->whereNotNull('resolved_at'), 'resolved_at',
            fn (AccountRequirement $r) => $this->item($r->resolved_at, 'circle-check', 'success', "Pendência resolvida: {$r->typeLabel()}", $r->resolution));
    }

    /** Log da equipe sobre a conta, uma fonte por assunto. */
    private function staffActions(): array
    {
        $query = fn () => StaffAuditLog::with('actor')->where('target_type', 'account')->where('target_id', $this->account->id);
        $sources = [];
        foreach (self::AUDIT_GROUPS as $group => $actions) {
            $sources[] = $this->source($group, $query()->whereIn('action', $actions), 'created_at', fn (StaffAuditLog $log) => $this->auditItem($log, $group));
        }
        $handled = array_merge(self::AUDIT_SKIP, ...array_values(self::AUDIT_GROUPS));
        $sources[] = $this->source('staff', $query()->whereNotIn('action', $handled), 'created_at', fn (StaffAuditLog $log) => $this->auditItem($log, 'staff'));

        return $sources;
    }

    private function auditItem(StaffAuditLog $log, string $group): object
    {
        [$icon, $variant] = self::AUDIT_STYLE[$log->action] ?? [self::GROUP_ICONS[$group], 'neutral'];
        $detail = collect($log->details())->map(fn (string $value, string $key) => "{$key}: {$value}")->prepend($log->reason)->filter()->implode("\n");

        return $this->item($log->created_at, $icon, $variant, $log->actionLabel(), $detail ?: null, $log->actor?->name ?? 'Terminal');
    }

    // ------------------------------------------------------------ apoio

    /**
     * Fonte vinda de uma consulta: filtra o período e lê só o que a página precisa.
     *
     * @param  mixed  $query  consulta do Eloquent ou do query builder
     * @param  mixed  $column  coluna (ou expressão) da data
     * @param  bool  $unix  a coluna guarda segundos, como nas tabelas do jogo
     */
    private function source(string $group, mixed $query, mixed $column, Closure $map, bool $unix = false): array
    {
        foreach (['>=' => $this->from, '<=' => $this->to] as $operator => $date) {
            if ($date) {
                $query->where($column, $operator, $unix ? $date->getTimestamp() : $date->format('Y-m-d H:i:s'));
            }
        }

        return [
            'group' => $group,
            'count' => fn () => $query->clone()->count(),
            'newest' => fn (int $limit) => collect($query->clone()->orderByDesc($column)->limit($limit)->get()->all())->map($map),
        ];
    }

    /** Fonte pequena, já em memória. */
    private function fixed(string $group, Collection $items): array
    {
        $items = $items->filter(fn (object $i) => (! $this->from || $i->date?->gte($this->from)) && (! $this->to || $i->date?->lte($this->to)))->values();

        return ['group' => $group, 'count' => fn () => $items->count(), 'newest' => fn (int $limit) => $items];
    }

    private function item(?Carbon $date, string $icon, string $variant, string $title, ?string $detail = null, ?string $by = null,
        ?string $ip = null, ?string $agent = null, ?string $url = null, ?string $link = null): object
    {
        return (object) compact('date', 'icon', 'variant', 'title', 'detail', 'by', 'ip', 'agent', 'url', 'link');
    }

    private function requirementQuery(): mixed
    {
        return AccountRequirement::where('account_id', $this->account->id)
            ->where(fn ($q) => $q->where('type', '!=', 'acknowledge_warning')->orWhere('status', 'cancelled'));
    }

    private function auctions(): mixed
    {
        return $this->canary('character_auctions')->join('players', 'players.id', '=', 'character_auctions.player_id')
            ->select('character_auctions.*', 'players.name');
    }

    private function canary(string $table): mixed
    {
        return DB::connection('canary')->table($table);
    }

    private function gameDate(mixed $timestamp): Carbon
    {
        return Carbon::createFromTimestamp((int) $timestamp)->setTimezone(config('app.timezone'));
    }

    private function orderUrl(ShopOrder $order): ?string
    {
        return $this->viewerCan(StaffPermission::PaymentsView) ? route('admin.payments.show', $order) : null;
    }

    private function viewerCan(StaffPermission $permission): bool
    {
        return Gate::forUser($this->viewer)->allows($permission->value);
    }
}
