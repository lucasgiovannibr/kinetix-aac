<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use App\Models\TicketReply;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Mensagens prontas do suporte: quem responde tickets cria, edita e apaga. Tudo fica na auditoria. */
class TicketReplyController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.ticket-replies.index', [
            'replies' => TicketReply::orderByRaw('CASE WHEN category IS NULL THEN 0 ELSE 1 END')->orderBy('category')->orderBy('title')->get(),
            'editing' => $request->integer('edit') ? TicketReply::find($request->integer('edit')) : null,
            'categories' => array_map(fn (array $info) => $info[0], Ticket::CATEGORY_INFO),
            'placeholders' => TicketReply::PLACEHOLDERS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $reply = TicketReply::create($this->validated($request));
        $this->audit('reply.create', $reply);

        return redirect()->route('admin.ticket-replies')->with('status', 'Mensagem pronta criada.');
    }

    public function update(Request $request, TicketReply $reply): RedirectResponse
    {
        $previous = $reply->body;
        $reply->update($this->validated($request, $reply));
        $this->audit('reply.update', $reply, $reply->wasChanged('body') ? ['previous_text' => $previous] : []);

        return redirect()->route('admin.ticket-replies')->with('status', 'Mensagem pronta atualizada.');
    }

    public function destroy(TicketReply $reply): RedirectResponse
    {
        $this->audit('reply.delete', $reply, ['text' => $reply->body]);
        $reply->delete();

        return redirect()->route('admin.ticket-replies')->with('status', 'Mensagem pronta excluída.');
    }

    /** @return array{title: string, body: string, category: ?string} */
    private function validated(Request $request, ?TicketReply $reply = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:60', Rule::unique(TicketReply::class)->ignore($reply)],
            'body' => ['required', 'string', 'min:5', 'max:4000', function (string $attribute, mixed $value, Closure $fail) {
                // Um marcador errado iria para o jogador do jeito que foi escrito.
                preg_match_all('/\{[^{}\s]*\}/u', (string) $value, $found);
                if ($unknown = array_diff($found[0], array_keys(TicketReply::PLACEHOLDERS))) {
                    $fail('Marcador que não existe: '.implode(', ', array_unique($unknown)).'. Use só os da lista.');
                }
            }],
            'category' => ['nullable', Rule::in(array_keys(Ticket::CATEGORY_INFO))],
        ]);
    }

    /** @param  array<string, string>  $data */
    private function audit(string $action, TicketReply $reply, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'ticket_reply', 'id' => $reply->id, 'label' => $reply->title], data: $data);
    }
}
