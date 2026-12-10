<?php

namespace App\Models;

use Database\Factories\TicketFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    /** @use HasFactory<TicketFactory> */
    use HasFactory;

    /** Categorias mostradas como cartões na criação: chave => [nome, descrição]. */
    public const CATEGORY_INFO = [
        'bug' => ['Bug Report', 'Erros do jogo, falhas exploráveis e problemas técnicos.'],
        'map' => ['Erro no Mapa', 'Problemas encontrados no mapa (erro visual, spawn errado etc.).'],
        'lag' => ['Lag', 'Problemas de conexão, rota até o servidor e travamentos por lag.'],
        'report' => ['Denúncia', 'Jogadores usando bot, trapaças ou desrespeitando as regras.'],
        'account' => ['Conta', 'Acesso à conta, e-mail, recuperação ou personagens.'],
        'payment' => ['Doações', 'Entrega, pagamento e envio de Coins ou tempo VIP.'],
        'suggestion' => ['Dúvidas e Sugestões', 'Qualquer dúvida ou sugestão sobre o conteúdo do jogo.'],
        'tutor' => ['Candidatura a Tutor', 'Candidatar-se ao cargo de tutor do servidor.'],
        'stream' => ['Autorização para Stream', 'Pedir autorização para transmitir o jogo ao vivo.'],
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
        'other' => 'Outro',
    ];

    public const STATUSES = ['open' => 'Aguardando equipe', 'answered' => 'Respondido', 'closed' => 'Fechado'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_reply_at' => 'datetime'];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class)->oldest();
    }

    public function scopeOf(Builder $query, int $accountId): Builder
    {
        return $query->where('account_id', $accountId);
    }

    /** Última mensagem há mais de 24 horas (combine com status open para "atrasados"). */
    public function scopeLate(Builder $query): Builder
    {
        return $query->where('last_reply_at', '<', now()->subDay());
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
