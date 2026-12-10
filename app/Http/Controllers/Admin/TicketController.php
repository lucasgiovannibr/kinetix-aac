<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\KnownIssue;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketMessage;
use App\Support\AccountHistory;
use App\Support\AccountLookup;
use App\Support\Punishments;
use App\Support\RecoveryClaim;
use App\Support\ReportQueue;
use App\Support\TicketMail;
use App\Support\TicketReplies;
use App\Support\Worlds;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Fila de tickets de suporte: a equipe lê, assume, responde (ou deixa nota interna), fecha e reabre. */
class TicketController extends Controller
{
    public function index(Request $request): View
    {
        // Sem filtro na URL, a fila abre nos tickets que esperam a equipe.
        $status = $request->has('status') ? (string) $request->query('status') : 'open';
        $status = array_key_exists($status, Ticket::STATUSES) ? $status : '';
        $category = array_key_exists($c = (string) $request->query('category'), Ticket::CATEGORIES) ? $c : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);
        // Fora do prazo: aguardando a equipe além do prazo da prioridade (o mesmo aviso do painel).
        $late = $request->boolean('late');
        if ($late) {
            $status = 'open';
        }
        // Responsável: mine (meus), none (ninguém assumiu) ou todos.
        $owner = in_array($o = (string) $request->query('owner'), ['mine', 'none'], true) ? $o : '';
        $me = (int) $request->user()->id;
        $visible = fn () => Ticket::visibleTo($request->user());

        $tickets = $visible()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($late, fn ($q) => $q->late())
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($owner === 'mine', fn ($q) => $q->where('assigned_to', $me))
            ->when($owner === 'none', fn ($q) => $q->whereNull('assigned_to'))
            ->with('latestMessage')
            ->withCount('publicMessages')
            ->when($search !== '', fn ($q) => $this->search($q, $search))
            // Aguardando equipe: fora do prazo, prioridade e espera; nas outras listas, a mais recente primeiro.
            ->when($status === 'open', fn ($q) => $q->queueOrder(), fn ($q) => $q->orderByDesc('last_reply_at')->orderByDesc('id'))
            ->paginate(25)
            ->withQueryString();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'accounts' => Account::whereIn('id', $tickets->pluck('account_id')->merge($tickets->pluck('assigned_to'))->filter()->unique())->pluck('name', 'id'),
            'owner' => $owner, 'me' => $me,
            'mineCount' => $visible()->where('assigned_to', $me)->notClosed()->count(),
            'stats' => $this->stats($visible),
            'counts' => $visible()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'lateCount' => $visible()->where('status', 'open')->late()->count(),
            'status' => $status, 'category' => $category, 'search' => $search, 'late' => $late,
            'statuses' => Ticket::STATUSES, 'categories' => array_diff_key(Ticket::CATEGORIES, array_flip(Ticket::hiddenCategoriesFor($request->user()))),
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $ticket->load(['messages.attachments', 'shopOrder', 'knownIssue']);
        $account = Account::find($ticket->account_id);
        $punishments = AccountLookup::punishments($ticket->account_id);

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'account' => $account,
            'assignee' => $ticket->assigned_to ? Account::find($ticket->assigned_to) : null,
            'characters' => DB::connection('canary')->table('players')->where('account_id', $ticket->account_id)->where('deletion', 0)
                ->orderByDesc('level')->limit(5)->get(['name', 'level', 'vocation']),
            'ticketCount' => $ticket->account_id ? Ticket::of($ticket->account_id)->count() : 1,
            'vocations' => config('ot.vocations'),
            'replies' => TicketReplies::for($account?->name ?? 'jogador', $ticket->id),
            'canViewAccount' => Gate::allows(StaffPermission::PlayersView->value, Worlds::default()),
            'otherTickets' => $ticket->account_id ? Ticket::of($ticket->account_id)->visibleTo($request->user())->whereKeyNot($ticket->id)->latest('id')->limit(5)->get() : collect(),
            'punishments' => $punishments,
            'accountContext' => $ticket->account_id && Gate::allows(StaffPermission::PlayersView->value, Worlds::default()) ? AccountHistory::context($ticket->account_id) : null,
            'canViewPayments' => Gate::allows(StaffPermission::PaymentsView->value),
            'staff' => $this->ticketStaff($ticket)->except($request->user()->id),
            'recovery' => $ticket->isGuest() ? RecoveryClaim::check($ticket) : null,
            'mergeTargets' => $ticket->isGuest() || $ticket->isClosed() ? collect() : Ticket::ownedBy($ticket->account_id)->visibleTo($request->user())
                ->notClosed()->whereKeyNot($ticket->id)->latest('id')->limit(20)->get(['id', 'subject']),
            'knownIssues' => KnownIssue::open()->latest('id')->pluck('title', 'id'),
            'online' => $this->onlineNames(array_filter([$ticket->character_name, $ticket->reported_name])),
            // Personagem denunciado (para pedir a troca de nome direto pela pendência na conta dele).
            'reportCount' => $ticket->category === 'report' && $ticket->reported_name ? ReportQueue::openCount($ticket->reported_name) : 0,
            'reportedBanReason' => Punishments::reasonForViolation(data_get($ticket->details, 'violation')),
            'reportedPlayer' => $ticket->reported_name ? DB::connection('canary')->table('players')
                ->where('name', $ticket->reported_name)->where('deletion', 0)->first(['id', 'account_id']) : null,
        ]);
    }

    public function reply(Request $request, Ticket $ticket): RedirectResponse
    {
        // Responder um ticket fechado o reabriria sem ninguém perceber: primeiro reabra.
        if ($ticket->isClosed()) {
            return redirect()->route('admin.tickets.show', $ticket)->with('status', 'Este ticket está fechado. Reabra o ticket para responder.');
        }

        $data = $request->validate([
            'body' => ['required', 'string', 'min:2', 'max:5000'],
            'then' => ['required', Rule::in(['answered', 'closed', 'note'])],
        ], [], ['body' => 'resposta']);

        // Nota interna: fica na conversa só para a equipe e não muda a situação do ticket.
        if ($data['then'] === 'note') {
            $message = $ticket->messages()->create(['from_staff' => true, 'internal' => true, 'author' => $request->user()->name, 'body' => $data['body']]);
            $this->audit('ticket.note', $ticket, ['message_id' => $message->id]);

            return redirect()->route('admin.tickets.show', $ticket)->with('status', 'Nota interna salva. O jogador não vê.');
        }

        $message = $ticket->messages()->create(['from_staff' => true, 'author' => $request->user()->name, 'body' => $data['body']]);
        // Quem responde um ticket sem responsável passa a ser o responsável.
        $ticket->update(['status' => $data['then'], 'last_reply_at' => now(), 'assigned_to' => $ticket->assigned_to ?? $request->user()->id]);
        $this->audit('ticket.reply', $ticket, ['message_id' => $message->id, 'status' => $data['then']]);
        TicketMail::replied($ticket);

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('status', $data['then'] === 'closed' ? 'Resposta enviada e ticket fechado.' : 'Resposta enviada.');
    }

    /** Fecha ou reabre o ticket sem responder. */
    public function status(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'closed'])]]);

        if ($ticket->status !== $data['status']) {
            // Reaberto volta para a fila contando a espera a partir de agora (não entra direto em "atrasado").
            $ticket->update(['status' => $data['status']] + ($data['status'] === 'open' ? ['last_reply_at' => now()] : []));
            $this->audit($data['status'] === 'closed' ? 'ticket.close' : 'ticket.reopen', $ticket);
        }

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('status', $data['status'] === 'closed' ? 'Ticket fechado.' : 'Ticket reaberto: voltou para a fila.');
    }

    /** Assumir o ticket (to=me), deixá-lo sem responsável (to=none) ou passá-lo a outro membro que atende tickets (to=id da conta). */
    public function assign(Request $request, Ticket $ticket): RedirectResponse
    {
        $me = (int) $request->user()->id;
        $staff = $this->ticketStaff($ticket);
        $data = $request->validate(['to' => ['required', Rule::in(['me', 'none', ...$staff->keys()->map(fn ($id) => (string) $id)])]]);
        $assignee = match ($data['to']) {
            'me' => $me,
            'none' => null,
            default => (int) $data['to'],
        };

        if ($ticket->assigned_to !== $assignee) {
            $ticket->update(['assigned_to' => $assignee]);
            $this->audit($assignee ? 'ticket.assign' : 'ticket.unassign', $ticket, $assignee && $assignee !== $me ? ['to' => $staff[$assignee]] : []);
        }

        return redirect()->route('admin.tickets.show', $ticket)->with('status', match (true) {
            $assignee === null => 'Ticket sem responsável: voltou para a equipe toda.',
            $assignee === $me => 'Você assumiu este ticket.',
            default => "Ticket passado para {$staff[$assignee]}.",
        });
    }

    /** Muda a categoria (o jogador escolheu errado). Fica na auditoria com a categoria anterior. */
    public function category(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['category' => ['required', Rule::in(array_keys(Ticket::CATEGORIES))]]);

        if ($ticket->category !== $data['category']) {
            $from = $ticket->categoryLabel();
            // A prioridade acompanha a categoria, a não ser que alguém já a tenha mudado à mão.
            $priority = $ticket->priority === Ticket::defaultPriority($ticket->category) ? Ticket::defaultPriority($data['category']) : $ticket->priority;
            $ticket->update(['category' => $data['category'], 'priority' => $priority]);
            $this->audit('ticket.category', $ticket, ['from' => $from, 'to' => $ticket->categoryLabel()]);
        }

        // Mudou para uma categoria que este membro não atende (ex.: Doações sem acesso a pagamentos).
        if (Gate::denies('manage', $ticket)) {
            return redirect()->route('admin.tickets')->with('status', "Ticket #{$ticket->id} passou para {$ticket->categoryLabel()}, que você não atende.");
        }

        return redirect()->route('admin.tickets.show', $ticket)->with('status', "Categoria alterada para {$ticket->categoryLabel()}.");
    }

    /**
     * Junta este ticket a outro em andamento da mesma conta: a conversa (com anexos) passa para o outro e este fecha
     * com um aviso apontando para lá. Pedidos de recuperação sem login não são mesclados (o contato é outro).
     */
    public function merge(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['into' => ['required', 'integer']], [], ['into' => 'ticket']);

        $target = $ticket->isGuest() || $ticket->isClosed() ? null
            : Ticket::ownedBy($ticket->account_id)->notClosed()->whereKeyNot($ticket->id)->find($data['into']);
        if (! $target || Gate::denies('manage', $target)) {
            return back()->withErrors(['into' => 'Escolha um ticket em andamento da mesma conta.']);
        }

        DB::transaction(function () use ($ticket, $target, $request) {
            $waiting = $ticket->status === 'open';
            $ticket->messages()->update(['ticket_id' => $target->id]);
            $target->messages()->create(['from_staff' => true, 'internal' => true, 'author' => 'Sistema',
                'body' => "Ticket #{$ticket->id} ({$ticket->subject}) mesclado aqui por {$request->user()->name}."]);
            $ticket->messages()->create(['from_staff' => true, 'author' => 'Sistema',
                'body' => "Este ticket foi juntado ao #{$target->id}, que trata do mesmo assunto. A conversa continua por lá."]);

            $ticket->update(['status' => 'closed', 'merged_into_id' => $target->id]);
            // Se o jogador esperava resposta no ticket juntado, o outro volta para a fila.
            $target->update([
                'status' => $waiting ? 'open' : $target->status,
                'last_reply_at' => max($target->last_reply_at, $ticket->last_reply_at),
            ]);
        });
        $this->audit('ticket.merge', $ticket, ['into' => $target->id]);

        return redirect()->route('admin.tickets.show', $target)->with('status', "Ticket #{$ticket->id} mesclado neste.");
    }

    /** Liga o ticket a um problema conhecido: quando o problema for resolvido, o jogador recebe a resposta. */
    public function issue(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['known_issue_id' => ['nullable', 'integer', Rule::exists('known_issues', 'id')->whereNull('resolved_at')]], [], ['known_issue_id' => 'problema conhecido']);

        $ticket->update(['known_issue_id' => $data['known_issue_id'] ?? null]);
        $ticket->load('knownIssue');
        $this->audit('ticket.issue', $ticket, ['issue' => $ticket->knownIssue?->title]);

        return redirect()->route('admin.tickets.show', $ticket)->with('status', $ticket->knownIssue
            ? "Ticket ligado a \"{$ticket->knownIssue->title}\". Quando o problema for resolvido, o jogador é avisado."
            : 'Ticket desligado do problema conhecido.');
    }

    /** Muda a prioridade (e com ela o prazo de resposta). */
    public function priority(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['priority' => ['required', Rule::in(array_keys(Ticket::PRIORITIES))]]);

        if ($ticket->priority !== $data['priority']) {
            $from = $ticket->priorityLabel();
            $ticket->update(['priority' => $data['priority']]);
            $this->audit('ticket.priority', $ticket, ['from' => $from, 'to' => $ticket->priorityLabel()]);
        }

        return redirect()->route('admin.tickets.show', $ticket)->with('status', "Prioridade: {$ticket->priorityLabel()}.");
    }

    /**
     * Membros da equipe que podem atender este ticket (id da conta => nome).
     *
     * @return Collection<int, string>
     */
    private function ticketStaff(Ticket $ticket): Collection
    {
        $ids = StaffMember::all()->filter(fn (StaffMember $member) => $member->allows(StaffPermission::TicketsReply))->pluck('account_id');

        return Account::whereIn('id', $ids)->orderBy('name')->get()
            ->filter(fn (Account $member) => Gate::forUser($member)->allows('manage', $ticket))
            ->pluck('name', 'id');
    }

    public function attachment(Ticket $ticket, int $attachment): StreamedResponse
    {
        $file = TicketAttachment::whereHas('message', fn ($q) => $q->where('ticket_id', $ticket->id))->findOrFail($attachment);

        return Storage::disk('local')->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Números do topo da fila (só das categorias que o membro atende): aguardando, fora do prazo, respondidos hoje,
     * tempo médio até a 1ª resposta e nota média dada pelos jogadores (30 dias).
     *
     * @param  Closure(): Builder  $visible
     * @return array{waiting: int, late: int, answeredToday: int, firstResponse: ?string, rating: ?float, ratings: int}
     */
    private function stats(Closure $visible): array
    {
        $recent = $visible()->where('created_at', '>=', now()->subDays(30))
            ->withMin(['messages as first_staff_at' => fn ($q) => $q->where('from_staff', true)->where('internal', false)], 'created_at')
            ->get(['id', 'created_at']);
        $minutes = $recent->filter(fn ($t) => $t->first_staff_at)
            ->map(fn ($t) => $t->created_at->diffInMinutes(Carbon::parse($t->first_staff_at)));
        $ratings = $visible()->whereNotNull('rating')->where('rated_at', '>=', now()->subDays(30))->pluck('rating');

        return [
            'waiting' => $visible()->where('status', 'open')->count(),
            'late' => $visible()->where('status', 'open')->late()->count(),
            'answeredToday' => TicketMessage::where('from_staff', true)->where('internal', false)->where('created_at', '>=', today())
                ->whereIn('ticket_id', $visible()->select('id'))->distinct()->count('ticket_id'),
            'firstResponse' => $minutes->isEmpty() ? null : $this->duration((int) round($minutes->avg())),
            'rating' => $ratings->isEmpty() ? null : round($ratings->avg(), 1),
            'ratings' => $ratings->count(),
        ];
    }

    /** 95 → "1 h 35 min"; 2000 → "1 d 9 h". */
    private function duration(int $minutes): string
    {
        return match (true) {
            $minutes < 60 => "{$minutes} min",
            $minutes < 1440 => intdiv($minutes, 60).' h'.($minutes % 60 ? ' '.($minutes % 60).' min' : ''),
            default => intdiv($minutes, 1440).' d'.(intdiv($minutes % 1440, 60) ? ' '.intdiv($minutes % 1440, 60).' h' : ''),
        };
    }

    /** Busca por número (#123), título, personagem citado ou nome da conta. */
    private function search(Builder $query, string $term): void
    {
        $number = ltrim($term, '#');
        if (ctype_digit($number)) {
            $query->whereKey((int) $number);

            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';
        $accountIds = Account::where('name', 'like', $like)->limit(50)->pluck('id');

        $query->where(fn ($q) => $q->where('subject', 'like', $like)
            ->orWhere('character_name', 'like', $like)
            ->orWhere('reported_name', 'like', $like)
            ->orWhere('guest_email', 'like', $like)
            ->orWhereIn('account_id', $accountIds));
    }

    /** @param  array<string, mixed>  $data */
    /**
     * Quais destes personagens estão online agora.
     *
     * @param  array<int, string>  $names
     * @return list<string>
     */
    private function onlineNames(array $names): array
    {
        if (! $names) {
            return [];
        }

        return DB::connection('canary')->table('players')->join('players_online', 'players_online.player_id', '=', 'players.id')
            ->whereIn('players.name', $names)->pluck('players.name')->all();
    }

    private function audit(string $action, Ticket $ticket, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'ticket', 'id' => $ticket->id, 'label' => "#{$ticket->id} {$ticket->subject}"], data: $data);
    }
}
