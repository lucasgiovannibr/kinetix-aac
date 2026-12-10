<?php

namespace App\Console\Commands;

use App\Models\AccountFreeze;
use App\Models\Ticket;
use App\Support\TicketMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CloseIdleTickets extends Command
{
    protected $signature = 'ot:close-idle-tickets';

    protected $description = 'Fecha os tickets respondidos pela equipe que ficaram sem resposta do jogador (ot.tickets.auto_close_days)';

    public function handle(): int
    {
        $days = (int) config('ot.tickets.auto_close_days');
        if ($days <= 0) {
            $this->info('Fechamento automático desligado.');

            return self::SUCCESS;
        }

        $closed = 0;
        // O ticket de uma conta congelada é o canal da análise: fica aberto até a equipe liberar a conta.
        Ticket::idle($days)->whereNotIn('id', AccountFreeze::active()->whereNotNull('ticket_id')->select('ticket_id'))->orderBy('id')->each(function (Ticket $ticket) use ($days, &$closed) {
            DB::transaction(function () use ($ticket, $days) {
                $ticket->messages()->create([
                    'from_staff' => true,
                    'author' => 'Sistema',
                    'body' => "Ticket fechado automaticamente após {$days} dias sem resposta. Se ainda precisar de ajuda, abra um novo ticket.",
                ]);
                $ticket->update(['status' => 'closed']);
            });
            TicketMail::autoClosed($ticket, $days);
            $closed++;
        });

        $this->info("Tickets fechados: {$closed}");

        return self::SUCCESS;
    }
}
