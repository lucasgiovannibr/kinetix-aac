<?php

namespace App\Models;

use Database\Factories\PollFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Poll extends Model
{
    /** @use HasFactory<PollFactory> */
    use HasFactory;

    /** Situação no painel (ver status()). */
    public const STATUSES = ['scheduled' => 'Agendada', 'open' => 'Aberta', 'closed' => 'Encerrada'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    public function options(): HasMany
    {
        return $this->hasMany(PollOption::class)->orderBy('position')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(PollVote::class);
    }

    public function isOpen(): bool
    {
        return $this->starts_at->isPast() && $this->ends_at->isFuture();
    }

    /** scheduled (ainda não começou), open ou closed. */
    public function status(): string
    {
        return match (true) {
            $this->starts_at->isFuture() => 'scheduled',
            $this->ends_at->isFuture() => 'open',
            default => 'closed',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status()];
    }

    /** Variante do <x-badge> para a situação. */
    public function statusVariant(): string
    {
        return ['scheduled' => 'info', 'open' => 'success', 'closed' => 'neutral'][$this->status()];
    }

    /** @return Collection<int, int> votos por opção (id da opção => total) */
    public function voteCounts(): Collection
    {
        return PollVote::where('poll_id', $this->id)->selectRaw('poll_option_id, count(*) as total')
            ->groupBy('poll_option_id')->pluck('total', 'poll_option_id')->map(fn ($total) => (int) $total);
    }

    public function scopeActive($q)
    {
        return $q->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function scopeClosed($q)
    {
        return $q->where('ends_at', '<=', now());
    }
}
