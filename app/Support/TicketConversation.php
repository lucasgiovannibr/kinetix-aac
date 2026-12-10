<?php

namespace App\Support;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * O que o jogador faz dentro de um ticket, igual para quem está logado e para o visitante de um pedido de
 * recuperação (que entra pelo link secreto): responder, avaliar e abrir anexos.
 */
class TicketConversation
{
    /** Resposta do jogador (com imagens): o ticket volta para a fila da equipe. */
    public static function reply(Ticket $ticket, Request $request, string $author): void
    {
        abort_if($ticket->isClosed(), 403);

        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000'], ...Ticket::attachmentRules()]);

        DB::transaction(function () use ($ticket, $data, $request, $author) {
            $ticket->messages()->create(['from_staff' => false, 'author' => $author, 'body' => $data['body']])
                ->storeAttachments($request->file('attachments', []));
            $ticket->update(['status' => 'open', 'last_reply_at' => now()]);
        });
    }

    /** Nota de 1 a 5 (e comentário) para o atendimento, uma vez, depois que o ticket fecha. */
    public static function rate(Ticket $ticket, Request $request): void
    {
        abort_unless($ticket->canBeRated(), 403);

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'rating_comment' => ['nullable', 'string', 'max:500'],
        ]);

        $ticket->update(['rating' => $data['rating'], 'rating_comment' => $data['rating_comment'] ?? null, 'rated_at' => now()]);
    }

    /** Imagem anexada a uma mensagem do próprio ticket. */
    public static function attachment(Ticket $ticket, int $attachment): StreamedResponse
    {
        $file = TicketAttachment::whereHas('message', fn ($q) => $q->where('ticket_id', $ticket->id)->where('internal', false))->findOrFail($attachment);

        return Storage::disk('local')->response($file->path, $file->original_name, [
            'Content-Type' => $file->mime,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
