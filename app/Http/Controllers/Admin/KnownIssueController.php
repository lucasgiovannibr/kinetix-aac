<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KnownIssue;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use App\Support\TicketMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Problemas conhecidos: aparecem para o jogador antes de abrir ticket. Ao resolver um, os tickets ligados a ele
 * recebem a resposta (e o e-mail) de uma vez.
 */
class KnownIssueController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.known-issues.index', [
            'open' => KnownIssue::open()->withCount(['tickets' => fn ($q) => $q->notClosed()])->latest('id')->get(),
            'resolved' => KnownIssue::whereNotNull('resolved_at')->withCount('tickets')->latest('resolved_at')->limit(20)->get(),
            'editing' => $request->integer('edit') ? KnownIssue::find($request->integer('edit')) : null,
            'categories' => array_map(fn ($info) => $info[0], Ticket::CATEGORY_INFO),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $issue = KnownIssue::create($this->validated($request) + ['created_by' => $request->user()->id]);
        $this->audit('issue.create', $issue);

        return redirect()->route('admin.known-issues')->with('status', 'Problema publicado no suporte.');
    }

    public function update(Request $request, KnownIssue $issue): RedirectResponse
    {
        $issue->update($this->validated($request));
        $this->audit('issue.update', $issue);

        return redirect()->route('admin.known-issues')->with('status', 'Problema atualizado.');
    }

    /** Marca como resolvido e responde todos os tickets em andamento ligados a ele. */
    public function resolve(Request $request, KnownIssue $issue): RedirectResponse
    {
        abort_if($issue->isResolved(), 403);
        $data = $request->validate(['message' => ['nullable', 'string', 'max:2000']], [], ['message' => 'mensagem']);

        $body = "O problema \"{$issue->title}\" foi corrigido.".(filled($data['message'] ?? null) ? "\n\n".trim($data['message']) : '')
            ."\n\nSe ainda acontecer com você, responda este ticket.";
        $tickets = $issue->tickets()->notClosed()->get();

        DB::transaction(function () use ($issue, $tickets, $body, $request) {
            $issue->update(['resolved_at' => now()]);
            foreach ($tickets as $ticket) {
                $ticket->messages()->create(['from_staff' => true, 'author' => $request->user()->name, 'body' => $body]);
                $ticket->update(['status' => 'answered', 'last_reply_at' => now()]);
            }
        });
        $tickets->each(fn (Ticket $ticket) => TicketMail::replied($ticket));
        $this->audit('issue.resolve', $issue, ['tickets' => $tickets->count()]);

        return redirect()->route('admin.known-issues')->with('status', "Problema resolvido. {$tickets->count()} ticket(s) respondido(s).");
    }

    public function destroy(KnownIssue $issue): RedirectResponse
    {
        $this->audit('issue.delete', $issue);
        $issue->delete();

        return redirect()->route('admin.known-issues')->with('status', 'Problema excluído.');
    }

    /** @return array{title: string, body: string, category: ?string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:4', 'max:120'],
            'body' => ['required', 'string', 'min:10', 'max:2000'],
            'category' => ['nullable', Rule::in(array_keys(Ticket::CATEGORY_INFO))],
        ]);
    }

    private function audit(string $action, KnownIssue $issue, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'known_issue', 'id' => $issue->id, 'label' => $issue->title], data: $data);
    }
}
