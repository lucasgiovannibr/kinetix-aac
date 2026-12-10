<?php

namespace App\Models;

use App\Enums\StaffPermission;
use App\Models\Canary\Account;
use App\Support\Worlds;
use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /**
     * Categorias mostradas como cartões na criação: chave => [nome, descrição]. Tutor e Stream têm telas próprias
     * (candidatura a tutor e programa de parceiros da Twitch); os tickets antigos delas continuam com o nome em CATEGORIES.
     */
    public const CATEGORY_INFO = [
        'bug' => ['Bug Report', 'Erros do jogo, falhas exploráveis e problemas técnicos.'],
        'map' => ['Erro no Mapa', 'Problemas encontrados no mapa (erro visual, spawn errado etc.).'],
        'lag' => ['Lag', 'Problemas de conexão, rota até o servidor e travamentos por lag.'],
        'report' => ['Denúncia', 'Jogadores usando bot, trapaças ou desrespeitando as regras.'],
        'account' => ['Conta', 'Acesso à conta, e-mail, recuperação ou personagens.'],
        'payment' => ['Doações', 'Entrega, pagamento e envio de Coins ou tempo VIP.'],
        'suggestion' => ['Dúvidas e Sugestões', 'Qualquer dúvida ou sugestão sobre o conteúdo do jogo.'],
        'appeal' => ['Contestação de Punição', 'Contestar um banimento ou outra punição aplicada à sua conta.'],
        'other' => ['Outro', 'Assuntos que não se encaixam nas outras categorias.'],
    ];

    public const CATEGORIES = [
        'bug' => 'Bug Report',
        'map' => 'Erro no Mapa',
        'lag' => 'Lag',
        'report' => 'Denúncia',
        'account' => 'Conta',
        'payment' => 'Doações',
        'suggestion' => 'Dúvidas e Sugestões',
        'tutor' => 'Candidatura a Tutor',
        'stream' => 'Autorização para Stream',
        'appeal' => 'Contestação de Punição',
        'other' => 'Outro',
    ];

    /**
     * Ajuda rápida mostrada ao escolher a categoria, antes de abrir o ticket: [texto, rota, texto do link, parâmetros da rota].
     *
     * @var array<string, array{0: string, 1?: string, 2?: string, 3?: array<string, string>}>
     */
    public const CATEGORY_HELP = [
        'report' => ['Viu a infração no jogo? Use o Ctrl+R em cima do personagem ou da fala: a denúncia chega aqui como ticket, com a fala registrada pelo servidor.'],
        'lag' => ['Informe sua cidade, seu provedor de internet e o horário. Se puder, anexe o resultado de um ping ou tracert até o servidor.'],
        'account' => ['Esqueceu a senha ou tem a Recovery Key? Você recupera a conta sozinho, sem esperar a equipe.', 'password.request', 'Perdeu a Conta?'],
        'payment' => ['As Coins entram na conta alguns minutos depois que o pagamento é confirmado. Boleto e transferência podem levar até 3 dias úteis.'],
        'appeal' => ['Antes de contestar, releia as regras do servidor: a punição só é revista se não houve infração.', 'legal.show', 'Regras do servidor', ['slug' => 'rules']],
    ];

    /** Tipos de violação de uma denúncia (seguem as regras do servidor). */
    public const VIOLATIONS = [
        'name' => 'Nome ofensivo ou impróprio',
        'statement' => 'Ofensa, ameaça ou spam',
        'bot' => 'Bot, macro ou programa não autorizado',
        'afk' => 'Jogo ausente (caçando sozinho)',
        'bug_abuse' => 'Abuso de bug',
        'scam' => 'Golpe ou acesso à conta de outra pessoa',
        'staff' => 'Fingir ser da equipe',
        'other' => 'Outra violação',
    ];

    /** Rótulos dos campos guardados em details, na ordem em que aparecem. */
    public const DETAIL_LABELS = [
        'game_report' => 'Denúncia feita no jogo',
        'game_reason' => 'Motivo escolhido no jogo',
        'violation' => 'Violação',
        'occurred_at' => 'Quando aconteceu',
        'bug_type' => 'Tipo de relatório no jogo',
        'location' => 'Local no jogo',
        'player_position' => 'Posição do personagem',
        'steps' => 'Como reproduzir',
        'claimed_account' => 'Conta informada',
        'claimed_characters' => 'Personagens informados',
        'claimed_created' => 'Criação informada',
        'claimed_order' => 'Pedido informado',
    ];

    /** Prioridade de atendimento: define o prazo de resposta da equipe (horas em ot.tickets.deadline_hours). */
    public const PRIORITIES = ['urgent' => 'Urgente', 'high' => 'Alta', 'normal' => 'Normal', 'low' => 'Baixa'];

    /** Prioridade com que cada categoria entra na fila (a equipe pode mudar depois). */
    public const CATEGORY_PRIORITY = [
        'payment' => 'high', 'account' => 'high', 'appeal' => 'normal', 'report' => 'normal', 'bug' => 'normal', 'lag' => 'normal',
        'other' => 'normal', 'map' => 'low', 'suggestion' => 'low', 'tutor' => 'low', 'stream' => 'low',
    ];

    /** Categorias que só quem tem a permissão vê na fila (as demais: qualquer um com tickets.reply). */
    public const CATEGORY_PERMISSION = [
        'payment' => StaffPermission::PaymentsView,
        'appeal' => StaffPermission::PlayersBan,
    ];

    public const STATUSES = ['open' => 'Aguardando equipe', 'answered' => 'Respondido', 'closed' => 'Fechado'];

    /** Até quantas imagens cada mensagem pode levar. */
    public const MAX_FILES = 3;

    /**
     * Regras de validação dos anexos (imagens de até 2 MB), na criação e nas respostas.
     *
     * @return array<string, array<int, string>>
     */
    public static function attachmentRules(): array
    {
        return [
            'attachments' => ['nullable', 'array', 'max:'.self::MAX_FILES],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp', 'mimetypes:image/jpeg,image/png,image/gif,image/webp', 'max:2048'],
        ];
    }

    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime', 'details' => 'array', 'rating' => 'integer', 'rated_at' => 'datetime', 'access_token' => 'encrypted'];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->oldest();
    }

    /** Só as mensagens que o jogador vê (sem as notas internas da equipe). */
    public function publicMessages(): HasMany
    {
        return $this->messages()->where('internal', false);
    }

    /** Última mensagem que o jogador vê (prévia na fila). */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(TicketMessage::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('internal', false));
    }

    /** Pedido da loja citado num ticket de Doações. */
    public function knownIssue(): BelongsTo
    {
        return $this->belongsTo(KnownIssue::class);
    }

    public function mergedInto(): BelongsTo
    {
        return $this->belongsTo(self::class, 'merged_into_id');
    }

    /** Aberto pelo jogo (Ctrl+R ou relatório de bug), importado de server_reports. */
    public function fromGame(): bool
    {
        return $this->source === 'game';
    }

    public function shopOrder(): BelongsTo
    {
        return $this->belongsTo(ShopOrder::class);
    }

    /**
     * Campos da categoria já prontos para exibir (rótulo => valor), sem os vazios.
     *
     * @return array<string, string>
     */
    public function detailRows(): array
    {
        $details = (array) $this->details;
        $rows = [];
        foreach (self::DETAIL_LABELS as $key => $label) {
            $value = $details[$key] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $rows[$label] = match ($key) {
                'violation' => self::VIOLATIONS[$value] ?? $value,
                'occurred_at' => Carbon::parse($value)->format('d/m/Y H:i'),
                'claimed_created' => Carbon::parse($value.'-01')->format('m/Y'),
                default => (string) $value,
            };
        }

        return $rows;
    }

    /** Conta da equipe que assumiu o ticket. */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'assigned_to');
    }

    public function scopeOf(Builder $query, int $accountId): Builder
    {
        return $query->where('account_id', $accountId);
    }

    /** Tickets que o dono da conta vê no site: sem os pedidos de recuperação feitos por visitantes para a conta. */
    public function scopeOwnedBy(Builder $query, int $accountId): Builder
    {
        return $query->where('account_id', $accountId)->whereNull('guest_email');
    }

    /** Só as categorias que o membro da equipe pode atender (ver CATEGORY_PERMISSION). */
    public function scopeVisibleTo(Builder $query, Account $staff): Builder
    {
        $hidden = self::hiddenCategoriesFor($staff);

        return $hidden ? $query->whereNotIn('category', $hidden) : $query;
    }

    /**
     * Categorias que o membro da equipe não pode ver.
     *
     * @return list<string>
     */
    public static function hiddenCategoriesFor(Account $staff): array
    {
        return array_keys(array_filter(self::CATEGORY_PERMISSION, fn (StaffPermission $permission) => ! Gate::forUser($staff)->allows($permission->value, Worlds::default())));
    }

    /** Pedido de recuperação aberto sem login (o contato é por e-mail, com link secreto). */
    public function isGuest(): bool
    {
        return $this->guest_email !== null;
    }

    /** Endereço do ticket para o jogador (o visitante usa o link com o token). */
    public function playerUrl(): string
    {
        return $this->isGuest()
            ? route('support.guest.show', ['ticket' => $this->id, 'token' => $this->access_token])
            : route('account.tickets.show', $this);
    }

    /** O jogador pode avaliar: ticket fechado, com resposta da equipe e ainda sem nota. */
    public function canBeRated(): bool
    {
        return $this->isClosed() && $this->rating === null
            && $this->messages()->where('from_staff', true)->where('internal', false)->where('author', '!=', 'Sistema')->exists();
    }

    /** Prioridade padrão de uma categoria. */
    public static function defaultPriority(string $category): string
    {
        return self::CATEGORY_PRIORITY[$category] ?? 'normal';
    }

    /**
     * Horas que a equipe tem para responder em cada prioridade.
     *
     * @return array<string, int>
     */
    public static function deadlineHours(): array
    {
        return array_map('intval', array_replace(['urgent' => 4, 'high' => 12, 'normal' => 24, 'low' => 72], (array) config('ot.tickets.deadline_hours')));
    }

    /** "urgente 4 h, alta 12 h, normal 24 h, baixa 72 h" (para dicas na tela). */
    public static function deadlineSummary(): string
    {
        return collect(self::deadlineHours())->map(fn (int $hours, string $priority) => mb_strtolower(self::PRIORITIES[$priority] ?? $priority)." {$hours} h")->implode(', ');
    }

    /** Prazo da próxima resposta da equipe (só quando o ticket aguarda a equipe). */
    public function dueAt(): ?Carbon
    {
        $hours = self::deadlineHours()[$this->priority] ?? 24;

        return $this->status === 'open' && $this->last_reply_at ? $this->last_reply_at->copy()->addHours($hours) : null;
    }

    public function isOverdue(): bool
    {
        return (bool) $this->dueAt()?->isPast();
    }

    public function priorityLabel(): string
    {
        return self::PRIORITIES[$this->priority] ?? $this->priority;
    }

    /** Cor do selo de prioridade (variante do <x-badge>). */
    public function priorityVariant(): string
    {
        return match ($this->priority) {
            'urgent' => 'danger',
            'high' => 'warning',
            'low' => 'neutral',
            default => 'info',
        };
    }

    /** Tickets que ainda não foram fechados (aguardando equipe ou respondidos). */
    public function scopeNotClosed(Builder $query): Builder
    {
        return $query->where('status', '!=', 'closed');
    }

    /** Respondidos pela equipe e sem resposta do jogador há mais de $days dias (fechamento automático). */
    public function scopeIdle(Builder $query, int $days): Builder
    {
        return $query->where('status', 'answered')->where('last_reply_at', '<', now()->subDays($days));
    }

    /** Quando o ticket respondido fecha sozinho, se o jogador não responder (null se não se aplica). */
    public function autoClosesAt(): ?Carbon
    {
        $days = (int) config('ot.tickets.auto_close_days');

        return $this->status === 'answered' && $days > 0 && $this->last_reply_at ? $this->last_reply_at->copy()->addDays($days) : null;
    }

    /** Fora do prazo da prioridade: última mensagem mais antiga que o prazo (combine com status open para "atrasados"). */
    public function scopeLate(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            foreach (self::deadlineHours() as $priority => $hours) {
                $query->orWhere(fn (Builder $q) => $q->where('priority', $priority)->where('last_reply_at', '<', now()->subHours($hours)));
            }
        });
    }

    /** Ordem da fila: fora do prazo primeiro, depois a prioridade e, por fim, quem espera há mais tempo. */
    public function scopeQueueOrder(Builder $query): Builder
    {
        $late = [];
        $bindings = [];
        foreach (self::deadlineHours() as $priority => $hours) {
            $late[] = '(priority = ? AND last_reply_at < ?)';
            array_push($bindings, $priority, now()->subHours($hours));
        }

        return $query->orderByRaw('CASE WHEN '.implode(' OR ', $late).' THEN 0 ELSE 1 END', $bindings)
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END")
            ->orderBy('last_reply_at')->orderBy('id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Cor do selo de status (variante do <x-badge>).
     */
    public function statusVariant(): string
    {
        return match ($this->status) {
            'open' => 'warning',
            'answered' => 'success',
            default => 'neutral',
        };
    }

    public function isClosed(): bool
    {
        return $this->status === 'closed';
    }
}
