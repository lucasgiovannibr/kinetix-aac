<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Candidatura ao cargo de tutor (ajudante dos novatos no jogo). Uma por conta; recusada, pode ser enviada de novo. */
class TutorApplication extends Model
{
    public const STATUSES = ['pending' => 'Em análise', 'approved' => 'Aprovado', 'rejected' => 'Recusado'];

    /** Requisitos mostrados na tela e conferidos no envio. */
    public const MIN_LEVEL = 50;

    public const MIN_ACCOUNT_DAYS = 30;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime', 'hours_per_week' => 'integer'];
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'decided_by');
    }

    public function statusVariant(): string
    {
        return ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$this->status] ?? 'neutral';
    }
}
