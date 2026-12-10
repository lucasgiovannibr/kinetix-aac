<?php

namespace App\Models;

use App\Models\Canary\Account;
use App\Support\World;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Uma ação da equipe (quem, o quê, em quem, por quê, de onde). Registro permanente: não pode ser alterado nem
 * apagado pelo site. Crie sempre com StaffAuditLog::record().
 */
class StaffAuditLog extends Model
{
    public const UPDATED_AT = null;

    /** Nome das ações para exibir. Ação nova = uma linha aqui (sem ela, aparece o código da ação). */
    public const ACTIONS = [
        'staff.grant' => 'Cargo na equipe dado',
        'staff.revoke' => 'Cargo na equipe retirado',
        'staff.update' => 'Cargo na equipe alterado',
        'account.view' => 'Ficha da conta aberta',
        'news.create' => 'Notícia criada',
        'news.update' => 'Notícia editada',
        'news.delete' => 'Notícia excluída',
        'poll.create' => 'Enquete criada',
        'poll.update' => 'Enquete editada',
        'poll.close' => 'Enquete encerrada',
        'poll.delete' => 'Enquete excluída',
        'ticket.reply' => 'Ticket respondido',
        'ticket.close' => 'Ticket fechado',
        'ticket.reopen' => 'Ticket reaberto',
        'coins.adjust' => 'Coins ajustadas',
        'order.credit' => 'Pedido creditado pela equipe',
        'code.create' => 'Código de resgate criado',
        'code.disable' => 'Código de resgate desativado',
        'partner.approve' => 'Parceiro da Twitch aprovado',
        'partner.reject' => 'Parceiro da Twitch recusado',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['data' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('O log de auditoria não pode ser alterado.'));
        static::deleting(fn () => throw new LogicException('O log de auditoria não pode ser apagado.'));
    }

    /**
     * Registra uma ação. Sem `$actor`, usa a conta logada (ou nenhuma, quando roda pelo console).
     *
     * @param  array{type?: string, id?: int|null, label?: string|null}  $target
     * @param  array<string, mixed>  $data
     */
    public static function record(string $action, array $target = [], ?string $reason = null, array $data = [], ?World $world = null, ?Account $actor = null): self
    {
        $actor ??= auth()->user();
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return self::create([
            'account_id' => $actor?->id,
            'action' => $action,
            'world' => $world?->slug,
            'target_type' => $target['type'] ?? null,
            'target_id' => $target['id'] ?? null,
            'target_label' => $target['label'] ?? null,
            'reason' => $reason,
            'data' => $data ?: null,
            'ip' => $request?->ip(),
            'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 255) : null,
        ]);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action] ?? $this->action;
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
