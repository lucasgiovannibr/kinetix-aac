<?php

namespace App\Support;

use App\Models\AccountFreeze;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\Ticket;
use Illuminate\Support\Facades\DB;

/**
 * Congelar e liberar contas. Congelar abre um ticket com o jogador (a mensagem da equipe é a primeira da conversa),
 * derruba as sessões do jogo quando o congelamento é total e grava tudo no log de auditoria.
 *
 * Limite: quem já está dentro do jogo continua até sair; o site não tem como derrubar um jogador online.
 */
class AccountFreezes
{
    /**
     * Sem `$staff`, quem congela é o sistema (ex.: contestação de pagamento no Stripe).
     *
     * @param  array{level: string, reason: string, player_message: string, review_days: int}  $data
     */
    public static function freeze(Account $account, array $data, ?Account $staff = null): AccountFreeze
    {
        $freeze = DB::transaction(function () use ($account, $data, $staff) {
            $ticket = Ticket::create([
                'account_id' => $account->id, 'category' => 'account', 'subject' => 'Sua conta está em análise',
                'status' => 'answered', 'priority' => 'high', 'assigned_to' => $staff?->id, 'last_reply_at' => now(),
            ]);
            $ticket->messages()->create(['from_staff' => true, 'author' => $staff->name ?? 'Equipe', 'body' => $data['player_message']]);

            return AccountFreeze::create([
                'account_id' => $account->id,
                'level' => $data['level'],
                'reason' => $data['reason'],
                'player_message' => $data['player_message'],
                'review_at' => today()->addDays($data['review_days']),
                'ticket_id' => $ticket->id,
                'frozen_by' => $staff?->id,
            ]);
        });

        if ($freeze->blocksGame()) {
            DB::connection('canary')->table('account_sessions')->where('account_id', $account->id)->delete();
        }

        StaffAuditLog::record('account.freeze', ['type' => 'account', 'id' => $account->id, 'label' => $account->name], $data['reason'], [
            'level' => $freeze->levelLabel(), 'review_at' => $freeze->review_at->format('d/m/Y'), 'ticket_id' => $freeze->ticket_id,
        ], Worlds::default(), $staff);
        TicketMail::replied($freeze->ticket);

        return $freeze;
    }

    /** Libera a conta, avisa o jogador no ticket ligado e fecha o ticket. */
    public static function lift(AccountFreeze $freeze, string $reason, Account $staff): void
    {
        $freeze->update(['lifted_at' => now(), 'lifted_by' => $staff->id, 'lift_reason' => $reason]);

        if ($ticket = $freeze->ticket) {
            $ticket->messages()->create(['from_staff' => true, 'author' => $staff->name,
                'body' => 'A análise da sua conta terminou e ela foi liberada. Obrigado pela paciência.']);
            $ticket->update(['status' => 'closed', 'last_reply_at' => now()]);
            TicketMail::replied($ticket);
        }

        $account = $freeze->account;
        StaffAuditLog::record('account.unfreeze', ['type' => 'account', 'id' => $freeze->account_id, 'label' => $account?->name], $reason, [
            'level' => $freeze->levelLabel(), 'frozen_at' => $freeze->created_at->format('d/m/Y H:i'),
        ], Worlds::default(), $staff);
    }
}
