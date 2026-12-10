<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Conta congelada enquanto a equipe investiga (não é punição). Ativa enquanto `lifted_at` for null.
 * Crie e libere sempre por App\Support\AccountFreezes, que abre o ticket, derruba as sessões e grava a auditoria.
 */
class AccountFreeze extends Model
{
    /** Nível => [nome, o que bloqueia]. */
    public const LEVELS = [
        'full' => ['Total', 'Não entra no jogo nem faz ações de valor no site.'],
        'economy' => ['Só economia', 'Joga normalmente, mas não compra, não dá lances, não resgata códigos e não muda o e-mail.'],
    ];

    /** Prazos para a equipe revisar o caso: dias => rótulo. */
    public const REVIEW_DAYS = [1 => '1 dia', 3 => '3 dias', 7 => '7 dias', 14 => '14 dias', 30 => '30 dias'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['review_at' => 'date', 'lifted_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function frozenBy(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'frozen_by');
    }

    public function liftedBy(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'lifted_by');
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('lifted_at');
    }

    /** Ativos cuja data de revisão já chegou: aparecem como pendência no painel. */
    public function scopeDueForReview(Builder $query): void
    {
        $query->whereNull('lifted_at')->where('review_at', '<=', today());
    }

    /** O congelamento ativo da conta, se houver. */
    public static function activeFor(int $accountId): ?self
    {
        return self::active()->where('account_id', $accountId)->latest('id')->first();
    }

    public function isActive(): bool
    {
        return $this->lifted_at === null;
    }

    /** Total: também barra o login no jogo. */
    public function blocksGame(): bool
    {
        return $this->level === 'full';
    }

    public function isDueForReview(): bool
    {
        return $this->isActive() && $this->review_at->lte(today());
    }

    public function levelLabel(): string
    {
        return self::LEVELS[$this->level][0] ?? $this->level;
    }

    public function levelDescription(): string
    {
        return self::LEVELS[$this->level][1] ?? '';
    }
}
