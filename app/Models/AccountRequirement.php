<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pendência na conta: a equipe pede, o jogador resolve pelo site. Crie, resolva e cancele sempre por
 * App\Support\AccountRequirements (auditoria, e-mail e consequências ficam lá).
 */
class AccountRequirement extends Model
{
    /** Tipo => [nome, ícone, o que acontece se o prazo vencer]. */
    public const TYPES = [
        'rename_character' => ['Trocar nome do personagem', 'pencil-line', 'O personagem é bloqueado por nome (namelock) e não entra no jogo até trocar.'],
        'acknowledge_warning' => ['Advertência', 'triangle-alert', 'Fica registrada como não confirmada no histórico da conta.'],
        'enable_two_factor' => ['Ativar verificação em duas etapas', 'shield-check', 'Nada é bloqueado: fica registrada como não cumprida.'],
    ];

    /** Prazos para o jogador resolver: dias => rótulo. */
    public const DUE_DAYS = [1 => '1 dia', 3 => '3 dias', 7 => '7 dias', 14 => '14 dias', 30 => '30 dias'];

    public const STATUSES = ['pending' => 'Pendente', 'done' => 'Resolvida', 'cancelled' => 'Cancelada'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'expired_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'cancelled_by');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', 'pending');
    }

    /** Pendentes com o prazo já vencido. */
    public function scopeOverdue(Builder $query): void
    {
        $query->where('status', 'pending')->where('due_at', '<', now());
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isOverdue(): bool
    {
        return $this->isPending() && $this->due_at->isPast();
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function typeIcon(): string
    {
        return self::TYPES[$this->type][1] ?? 'circle-alert';
    }

    public function consequence(): string
    {
        return self::TYPES[$this->type][2] ?? '';
    }

    public function statusLabel(): string
    {
        if ($this->isOverdue()) {
            return 'Vencida';
        }

        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusVariant(): string
    {
        return match (true) {
            $this->isOverdue() => 'danger',
            $this->status === 'pending' => 'warning',
            $this->status === 'done' => 'success',
            default => 'neutral',
        };
    }
}
