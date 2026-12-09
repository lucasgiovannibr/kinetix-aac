<?php

namespace App\Http\Controllers;

use App\Models\Canary\Account;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Tickets de suporte do jogador. A equipe responde pelo banco (ticket_messages com from_staff = 1). */
class TicketController extends Controller
{
    public const SORTS = ['last_reply' => 'Última resposta', 'created' => 'Data de criação', 'status' => 'Status'];

    public function index(Request $request)
    {
        $status = in_array($s = $request->query('status'), array_keys(Ticket::STATUSES), true) ? $s : null;
        $category = in_array($c = $request->query('category'), array_keys(Ticket::CATEGORIES), true) ? $c : null;
        $sort = array_key_exists($o = $request->query('sort'), self::SORTS) ? $o : 'last_reply';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $tickets = Ticket::of($request->user()->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->orderBy(['last_reply' => 'updated_at', 'created' => 'created_at', 'status' => 'status'][$sort], $dir)
            ->orderBy('id', $dir)
            ->paginate(10)->withQueryString();

        return view('account.tickets.index', compact('tickets', 'status', 'category', 'sort', 'dir') + ['sorts' => self::SORTS]);
    }

    public function create(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        return view('account.tickets.create', [
            'characters' => $account->players()->where('deletion', 0)->orderBy('name')->pluck('name'),
            'category' => $request->query('category'),
        ]);
    }

    public const MAX_FILES = 3;

    public function store(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        $characters = $account->players()->where('deletion', 0)->pluck('name')->all();

        $data = $request->validate([
            'category' => ['required', Rule::in(array_keys(Ticket::CATEGORIES))],
            'character_name' => [$characters ? 'required' : 'nullable', Rule::in($characters)],
            'subject' => ['required', 'string', 'min:4', 'max:78'],
            'body' => ['required', 'string', 'min:10', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ], [], [
            'category' => 'categoria', 'subject' => 'título', 'character_name' => 'personagem', 'body' => 'mensagem',
            'attachments' => 'anexos', 'attachments.*' => 'anexo',
        ]);

        $ticket = DB::transaction(function () use ($data, $account, $request) {
            $ticket = Ticket::create([
                'account_id' => $account->id,
                'category' => $data['category'],
                'subject' => $data['subject'],
                'character_name' => $data['character_name'] ?? null,
                'status' => 'open',
                'last_reply_at' => now(),
            ]);
            $message = $ticket->messages()->create(['from_staff' => false, 'author' => $account->name, 'body' => $data['body']]);
            foreach ($request->file('attachments', []) as $file) {
                $message->attachments()->create([
                    'path' => $file->store("tickets/{$ticket->id}", 'local'),
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 120),
                    'mime' => $file->getMimeType(),
                    'size' => $file->getSize(),
                ]);
            }

            return $ticket;
        });

        return redirect()->route('account.tickets.show', $ticket)->with('status', "Ticket #{$ticket->id} aberto. A equipe responderá por aqui.");
    }

    /** Mostra um anexo só para o dono do ticket. */
    public function attachment(Request $request, int $ticket, int $attachment)
    {
        $ticket = $this->ticket($request, $ticket);
        $attachment = TicketAttachment::whereHas('message', fn ($q) => $q->where('ticket_id', $ticket->id))->findOrFail($attachment);

        return Storage::disk('local')->response($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function show(Request $request, int $ticket)
    {
        return view('account.tickets.show', ['ticket' => $this->ticket($request, $ticket)->load('messages.attachments')]);
    }

    public function reply(Request $request, int $ticket)
    {
        $ticket = $this->ticket($request, $ticket);
        abort_if($ticket->isClosed(), 403);

        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']], [], ['body' => 'mensagem']);

        $ticket->messages()->create(['from_staff' => false, 'author' => $request->user()->name, 'body' => $data['body']]);
        $ticket->update(['status' => 'open', 'last_reply_at' => now()]);

        return redirect()->route('account.tickets.show', $ticket)->with('status', 'Resposta enviada.');
    }

    public function close(Request $request, int $ticket)
    {
        $this->ticket($request, $ticket)->update(['status' => 'closed']);

        return redirect()->route('account.tickets.show', $ticket)->with('status', 'Ticket fechado.');
    }

    private function ticket(Request $request, int $id): Ticket
    {
        return Ticket::of($request->user()->id)->findOrFail($id);
    }
}
