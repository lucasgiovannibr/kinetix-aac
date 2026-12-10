<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketRequest;
use App\Models\Canary\Account;
use App\Models\KnownIssue;
use App\Models\ShopOrder;
use App\Models\Ticket;
use App\Support\AccountLookup;
use App\Support\Shop;
use App\Support\TicketConversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Tickets de suporte do jogador. A equipe responde pelo painel (Admin\TicketController). */
class TicketController extends Controller
{
    public const SORTS = ['last_reply' => 'Última resposta', 'created' => 'Data de criação', 'status' => 'Status'];

    public function index(Request $request)
    {
        $status = in_array($s = $request->query('status'), array_keys(Ticket::STATUSES), true) ? $s : null;
        $category = in_array($c = $request->query('category'), array_keys(Ticket::CATEGORIES), true) ? $c : null;
        $sort = array_key_exists($o = $request->query('sort'), self::SORTS) ? $o : 'last_reply';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        $tickets = Ticket::ownedBy($request->user()->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($category, fn ($q) => $q->where('category', $category))
            ->when($sort === 'status',
                // Na ordem do atendimento: aguardando equipe, respondido, fechado.
                fn ($q) => $q->orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'answered' THEN 1 ELSE 2 END ".$dir),
                fn ($q) => $q->orderBy($sort === 'created' ? 'created_at' : 'last_reply_at', $dir))
            ->orderBy('id', $dir)
            ->paginate(10)->withQueryString();

        return view('account.tickets.index', compact('tickets', 'status', 'category', 'sort', 'dir') + [
            'sorts' => self::SORTS,
            'knownIssues' => KnownIssue::visible()->get(),
        ]);
    }

    public function create(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $maxOpen = (int) config('ot.tickets.max_open');

        return view('account.tickets.create', [
            'characters' => $account->players()->where('deletion', 0)->orderBy('name')->pluck('name'),
            // Categoria marcada ao abrir (ex.: "Fazer uma denúncia" chega com ?category=report).
            'category' => array_key_exists($c = (string) $request->query('category'), Ticket::CATEGORY_INFO) ? $c : 'bug',
            'maxOpen' => $maxOpen,
            'atLimit' => $maxOpen > 0 && Ticket::ownedBy($account->id)->notClosed()->count() >= $maxOpen,
            // Doações: o jogador escolhe o pedido; Contestação: vê as punições da conta.
            'orders' => ShopOrder::where('account_id', $account->id)->latest('id')->limit(20)->get()
                ->mapWithKeys(fn (ShopOrder $order) => [$order->id => "#{$order->id} · {$order->product_name} · ".Shop::money((int) $order->amount, $order->currency)
                    .' · '.$order->created_at->format('d/m/Y').' · '.(ShopOrder::STATUSES[$order->status] ?? $order->status)]),
            'punishments' => AccountLookup::punishments($account->id),
            'knownIssues' => KnownIssue::visible()->get(),
        ]);
    }

    public function store(StoreTicketRequest $request)
    {
        /** @var Account $account */
        $account = $request->user();
        $data = $request->validated();

        $ticket = DB::transaction(function () use ($data, $account, $request) {
            $ticket = Ticket::create([
                'account_id' => $account->id,
                'category' => $data['category'],
                'subject' => $data['subject'],
                'character_name' => $data['character_name'] ?? null,
                'reported_name' => $data['reported_name'] ?? null,
                'details' => $request->details(),
                'shop_order_id' => $data['shop_order_id'] ?? null,
                'status' => 'open',
                'priority' => Ticket::defaultPriority($data['category']),
                'last_reply_at' => now(),
            ]);
            $ticket->messages()->create(['from_staff' => false, 'author' => $account->name, 'body' => $data['body']])
                ->storeAttachments($request->file('attachments', []));

            return $ticket;
        });

        return redirect()->route('account.tickets.show', $ticket)->with('status', "Ticket #{$ticket->id} aberto. A equipe responderá por aqui.");
    }

    /** Mostra um anexo só para o dono do ticket. */
    public function attachment(Request $request, int $ticket, int $attachment)
    {
        return TicketConversation::attachment($this->ticket($request, $ticket), $attachment);
    }

    public function show(Request $request, int $ticket)
    {
        $ticket = $this->ticket($request, $ticket)->load(['messages' => fn ($q) => $q->where('internal', false), 'messages.attachments', 'shopOrder', 'knownIssue']);

        return view('account.tickets.show', [
            'ticket' => $ticket,
            'links' => [
                'back' => route('support'),
                'reply' => route('account.tickets.reply', $ticket),
                'close' => route('account.tickets.close', $ticket),
                'rate' => route('account.tickets.rate', $ticket),
                'attachmentRoute' => 'account.tickets.attachment',
                'attachmentParams' => [],
            ],
        ]);
    }

    public function reply(Request $request, int $ticket)
    {
        $ticket = $this->ticket($request, $ticket);
        TicketConversation::reply($ticket, $request, $request->user()->name);

        return redirect()->route('account.tickets.show', $ticket)->with('status', 'Resposta enviada.');
    }

    public function rate(Request $request, int $ticket)
    {
        $ticket = $this->ticket($request, $ticket);
        TicketConversation::rate($ticket, $request);

        return redirect()->route('account.tickets.show', $ticket)->with('status', 'Obrigado pela avaliação!');
    }

    public function close(Request $request, int $ticket)
    {
        $this->ticket($request, $ticket)->update(['status' => 'closed']);

        return redirect()->route('account.tickets.show', $ticket)->with('status', 'Ticket fechado.');
    }

    private function ticket(Request $request, int $id): Ticket
    {
        return Ticket::ownedBy($request->user()->id)->findOrFail($id);
    }
}
