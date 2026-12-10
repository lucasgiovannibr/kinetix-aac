<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nota interna da equipe sobre uma conta. O jogador nunca vê. */
class AccountNote extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['pinned' => 'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'created_by');
    }

    /** Fixadas primeiro, depois as mais novas. */
    public function scopeForAccount(Builder $query, int $accountId): void
    {
        $query->where('account_id', $accountId)->orderByDesc('pinned')->latest('id');
    }

    /** Quem escreveu pode apagar; quem gerencia a equipe também. */
    public function canBeDeletedBy(Account $staff): bool
    {
        return $this->created_by === $staff->id || $staff->can('staff.manage');
    }
}
