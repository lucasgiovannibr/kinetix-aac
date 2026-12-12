<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Mensagem pronta do suporte. A equipe escolhe uma no ticket, o texto entra na caixa de resposta com os dados do
 * jogador e pode ser editado antes de enviar.
 */
class TicketReply extends Model
{
    /** Marcadores trocados pelos dados do ticket: marcador => o que vira. */
    public const PLACEHOLDERS = [
        '{jogador}' => 'nome da conta',
        '{personagem}' => 'personagem citado no ticket',
        '{ticket}' => 'número do ticket',
        '{assunto}' => 'título do ticket',
    ];

    /** Botões visíveis no ticket; o resto abre em "Ver todas". */
    public const SHORTCUTS = 6;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_used_at' => 'datetime'];
    }

    /**
     * Separadas para um ticket: os atalhos (da categoria dele e gerais, as mais usadas primeiro) e as outras.
     *
     * @return array{shortcuts: Collection<int, self>, others: Collection<int, self>}
     */
    public static function forTicket(Ticket $ticket): array
    {
        $replies = self::orderByDesc('uses')->orderBy('id')->get();
        $shortcuts = $replies->where('category', $ticket->category)->concat($replies->whereNull('category'))->take(self::SHORTCUTS)->values();

        return ['shortcuts' => $shortcuts, 'others' => $replies->diff($shortcuts)->sortBy('title')->values()];
    }

    /** Texto com os dados do ticket no lugar dos marcadores. */
    public function textFor(Ticket $ticket, ?string $playerName): string
    {
        return strtr($this->body, [
            '{jogador}' => $playerName ?? 'jogador',
            '{personagem}' => $ticket->character_name ?: 'seu personagem',
            '{ticket}' => '#'.$ticket->id,
            '{assunto}' => $ticket->subject,
        ]);
    }

    /** Conta um uso sem mexer na data da última edição. */
    public static function countUse(int $id): void
    {
        self::whereKey($id)->toBase()->update(['uses' => DB::raw('uses + 1'), 'last_used_at' => now()]);
    }

    public function categoryLabel(): string
    {
        return $this->category ? (Ticket::CATEGORIES[$this->category] ?? $this->category) : 'Todas';
    }
}
