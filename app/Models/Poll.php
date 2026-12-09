<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Poll extends Model
{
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

    public function scopeActive($q)
    {
        return $q->where('starts_at', '<=', now())->where('ends_at', '>', now());
    }

    public function scopeClosed($q)
    {
        return $q->where('ends_at', '<=', now());
    }
}
