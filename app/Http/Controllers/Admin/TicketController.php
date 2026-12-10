<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Support\Worlds;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Fila de tickets de suporte: a equipe lê, responde, fecha e reabre. */
class TicketController extends Controller
{
    public function index(Request $request): View
    {
        // Sem filtro na URL, a fila abre nos tickets que esperam a equipe.
        $status = $request->has('status') ? (string) $request->query('status') : 'open';
        $status = array_key_exists($status, Ticket::STATUSES) ? $status : '';
        $category = array_key_exists($c = (string) $request->query('category'), Ticket::CATEGORIES) ? $c : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);
        // Atrasados: aguardando a equipe há mais de 24 horas (o mesmo aviso do painel).
        $late = $request->boolean('late');
        if ($late) {
            $status = 'open';
        }

        $tickets = Ticket::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($late, fn ($q) => $q->late())
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $this->search($q, $search))
            // Aguardando equipe: quem espera há mais tempo primeiro.
            ->orderBy('last_reply_at', $status === 'open' ? 'asc' : 'desc')
            ->orderBy('id', $status === 'open' ? 'asc' : 'desc')
            ->paginate(25)
            ->withQueryString();

        return view('admin.tickets.index', [
            'tickets' => $tickets,
            'accounts' => Account::whereIn('id', $tickets->pluck('account_id')->unique())->pluck('name', 'id'),
            'counts' => Ticket::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'lateCount' => Ticket::where('status', 'open')->late()->count(),
            'status' => $status, 'category' => $category, 'search' => $search, 'late' => $late,
            'statuses' => Ticket::STATUSES, 'categories' => Ticket::CATEGORIES,
        ]);
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $ticket->load('messages.attachments');

        return view('admin.tickets.show', [
            'ticket' => $ticket,
            'account' => Account::find($ticket->account_id),
            'canViewAccount' => Gate::allows(StaffPermission::PlayersView->value, Worlds::default()),
            'otherTickets' => Ticket::of($ticket->account_id)->whereKeyNot($ticket->id)->latest('id')->limit(5)->get(),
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
            'then' => ['required', Rule::in(['answered', 'closed'])],
        ], [], ['body' => 'resposta']);

        $message = $ticket->messages()->create(['from_staff' => true, 'author' => $request->user()->name, 'body' => $data['body']]);
        $ticket->update(['status' => $data['then'], 'last_reply_at' => now()]);
        $this->audit('ticket.reply', $ticket, ['message_id' => $message->id, 'status' => $data['then']]);

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('status', $data['then'] === 'closed' ? 'Resposta enviada e ticket fechado.' : 'Resposta enviada.');
    }

    /** Fecha ou reabre o ticket sem responder. */
    public function status(Request $request, Ticket $ticket): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['open', 'closed'])]]);

        if ($ticket->status !== $data['status']) {
            $ticket->update(['status' => $data['status']]);
            $this->audit($data['status'] === 'closed' ? 'ticket.close' : 'ticket.reopen', $ticket);
        }

        return redirect()->route('admin.tickets.show', $ticket)
            ->with('status', $data['status'] === 'closed' ? 'Ticket fechado.' : 'Ticket reaberto: voltou para a fila.');
    }

    public function attachment(Ticket $ticket, int $attachment): StreamedResponse
    {
        $file = TicketAttachment::whereHas('message', fn ($q) => $q->where('ticket_id', $ticket->id))->findOrFail($attachment);

        return Storage::disk('local')->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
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
            ->orWhereIn('account_id', $accountIds));
    }

    /** @param  array<string, mixed>  $data */
    private function audit(string $action, Ticket $ticket, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'ticket', 'id' => $ticket->id, 'label' => "#{$ticket->id} {$ticket->subject}"], data: $data);
    }
}
