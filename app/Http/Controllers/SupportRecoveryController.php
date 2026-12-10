<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecoveryRequest;
use App\Models\Ticket;
use App\Support\RecoveryClaim;
use App\Support\TicketConversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Recuperação de conta sem login: o visitante abre o pedido e acompanha pelo link secreto
 * (/support/ticket/{id}/{token}), que também chega por e-mail.
 */
class SupportRecoveryController extends Controller
{
    public function create(): View
    {
        return view('support.recovery');
    }

    public function store(StoreRecoveryRequest $request): RedirectResponse
    {
        $ticket = RecoveryClaim::open($request->validated(), $request->file('attachments', []));

        return redirect()->to($ticket->playerUrl())->with('status', "Pedido #{$ticket->id} aberto. A equipe responderá por aqui e avisará no e-mail informado.");
    }

    public function show(Ticket $ticket, string $token): View
    {
        $this->authorizeToken($ticket, $token);
        $ticket->load(['messages' => fn ($q) => $q->where('internal', false), 'messages.attachments']);

        return view('account.tickets.show', [
            'ticket' => $ticket,
            'links' => [
                'back' => null,
                'reply' => route('support.guest.reply', ['ticket' => $ticket->id, 'token' => $token]),
                'close' => null,
                'rate' => route('support.guest.rate', ['ticket' => $ticket->id, 'token' => $token]),
                'attachmentRoute' => 'support.guest.attachment',
                'attachmentParams' => ['token' => $token],
            ],
        ]);
    }

    public function reply(Request $request, Ticket $ticket, string $token): RedirectResponse
    {
        $this->authorizeToken($ticket, $token);
        TicketConversation::reply($ticket, $request, 'Visitante');

        return redirect()->to($ticket->playerUrl())->with('status', 'Resposta enviada.');
    }

    public function rate(Request $request, Ticket $ticket, string $token): RedirectResponse
    {
        $this->authorizeToken($ticket, $token);
        TicketConversation::rate($ticket, $request);

        return redirect()->to($ticket->playerUrl())->with('status', 'Obrigado pela avaliação!');
    }

    public function attachment(Ticket $ticket, string $token, int $attachment): StreamedResponse
    {
        $this->authorizeToken($ticket, $token);

        return TicketConversation::attachment($ticket, $attachment);
    }

    /** O link só vale para pedidos de visitante e com o token certo; qualquer erro parece "não existe". */
    private function authorizeToken(Ticket $ticket, string $token): void
    {
        abort_unless($ticket->isGuest() && hash_equals((string) $ticket->access_token, $token), 404);
    }
}
