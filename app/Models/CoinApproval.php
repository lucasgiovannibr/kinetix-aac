<?php

namespace App\Models;

use App\Enums\StaffPermission;
use App\Models\Canary\Account;
use App\Support\CoinLedger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Ajuste grande de coins esperando a aprovação de uma segunda pessoa da equipe (ot.admin.coins_approval_threshold).
 * Quem pediu não aprova o próprio pedido; ele pode cancelar enquanto estiver pendente. As coins só mudam ao aprovar.
 */
class CoinApproval extends Model
{
    protected $guarded = [];

    public const STATUSES = ['pending' => 'Aguardando', 'approved' => 'Aprovado', 'rejected' => 'Recusado', 'cancelled' => 'Cancelado'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'decided_at' => 'datetime'];
    }

    /** Valor a partir do qual o ajuste precisa de aprovação (0 = nunca). */
    public static function threshold(): int
    {
        return max(0, (int) config('ot.admin.coins_approval_threshold'));
    }

    public static function needsApproval(int $amount): bool
    {
        return self::threshold() > 0 && abs($amount) >= self::threshold();
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'decided_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function statusVariant(): string
    {
        return match ($this->status) {
            'pending' => 'warning',
            'approved' => 'success',
            'rejected' => 'danger',
            default => 'neutral',
        };
    }

    public function coinTypeLabel(): string
    {
        return CoinLedger::COIN_TYPES[CoinLedger::COLUMNS[$this->column] ?? -1] ?? $this->column;
    }

    /** Pessoas da equipe que podem aprovar este pedido (têm coins.manage e não são quem pediu). */
    public function approvers(): Collection
    {
        return StaffMember::with('account')->get()
            ->filter(fn (StaffMember $m) => $m->account_id !== $this->requested_by && $m->role->grants(StaffPermission::CoinsManage))
            ->values();
    }

    /**
     * Aplica o ajuste. A troca de status é atômica: dois cliques ao mesmo tempo não aplicam duas vezes.
     * Saldo insuficiente (ao tirar) devolve o pedido para pendente e lança o erro de validação.
     */
    public function approve(Account $approver): bool
    {
        $claimed = self::whereKey($this->id)->pending()->where('requested_by', '!=', $approver->id)
            ->update(['status' => 'approved', 'decided_by' => $approver->id, 'decided_at' => now()]);
        if (! $claimed) {
            return false;
        }

        $target = Account::find($this->account_id);
        try {
            if (! $target) {
                throw ValidationException::withMessages(['approval' => 'A conta do pedido não existe mais.']);
            }
            CoinLedger::adjust($target, $this->amount, $this->column, $this->reason, [
                'approval' => $this->id, 'requested_by' => $this->requester?->name,
            ]);
        } catch (ValidationException $e) {
            self::whereKey($this->id)->update(['status' => 'pending', 'decided_by' => null, 'decided_at' => null]);
            throw $e;
        }

        StaffAuditLog::record('coins.approve', ['type' => 'account', 'id' => $this->account_id, 'label' => $this->account_name], $this->reason, [
            'approval' => $this->id, 'amount' => $this->amount, 'requested_by' => $this->requester?->name,
        ]);
        $this->refresh();

        return true;
    }

    /** Recusa (outra pessoa) ou cancela (quem pediu). Só vale enquanto estiver pendente. */
    public function close(Account $by, string $status, ?string $note = null): bool
    {
        $closed = self::whereKey($this->id)->pending()->update(['status' => $status, 'decided_by' => $by->id, 'decided_at' => now(), 'decision_note' => $note]);
        if ($closed) {
            StaffAuditLog::record($status === 'rejected' ? 'coins.reject' : 'coins.cancel',
                ['type' => 'account', 'id' => $this->account_id, 'label' => $this->account_name], $note,
                ['approval' => $this->id, 'amount' => $this->amount, 'requested_by' => $this->requester?->name]);
            $this->refresh();
        }

        return (bool) $closed;
    }
}
