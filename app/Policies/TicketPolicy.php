<?php

namespace App\Policies;

use App\Enums\StaffPermission;
use App\Models\Canary\Account;
use App\Models\Ticket;
use Illuminate\Support\Facades\Gate;

/** Atendimento de tickets pela equipe: além de tickets.reply, algumas categorias pedem uma permissão a mais. */
class TicketPolicy
{
    /** Ler, responder e mexer no ticket pelo painel. */
    public function manage(Account $user, Ticket $ticket): bool
    {
        return Gate::forUser($user)->allows(StaffPermission::TicketsReply->value)
            && ! in_array($ticket->category, Ticket::hiddenCategoriesFor($user), true);
    }
}
