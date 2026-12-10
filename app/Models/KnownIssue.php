<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Problema que a equipe já conhece (bug, queda, atraso de entrega...). Aparece no suporte antes de abrir ticket e,
 * quando é resolvido, avisa os tickets ligados a ele.
 */
class KnownIssue extends Model
{
    /** Dias que um problema resolvido continua aparecendo (com o selo "Resolvido") para quem chega no suporte. */
    public const SHOW_RESOLVED_DAYS = 3;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** Em aberto ou resolvido há poucos dias: o que o jogador vê no suporte. */
    public function scopeVisible(Builder $query): void
    {
        $query->where(fn ($q) => $q->whereNull('resolved_at')->orWhere('resolved_at', '>=', now()->subDays(self::SHOW_RESOLVED_DAYS)))
            ->orderByRaw('CASE WHEN resolved_at IS NULL THEN 0 ELSE 1 END')->latest('id');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('resolved_at');
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }

    public function categoryLabel(): string
    {
        return $this->category ? (Ticket::CATEGORIES[$this->category] ?? $this->category) : 'Geral';
    }
}
