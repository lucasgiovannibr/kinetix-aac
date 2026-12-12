<?php

namespace App\Models;

use App\Models\Canary\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Alerta do antifraude. Crie sempre com FraudAlert::raise(): a mesma situação (fingerprint) não vira dois alertas.
 */
class FraudAlert extends Model
{
    /** Regra => nome para a equipe. */
    public const RULES = [
        'credit_missing' => 'Pedido pago sem crédito no extrato',
        'credit_orphan' => 'Crédito da loja sem pedido pago',
        'credit_duplicate' => 'Pedido creditado mais de uma vez',
        'new_account_transfer' => 'Conta nova recebendo muitas coins',
        'transfer_funnel' => 'Várias contas mandando coins para uma',
        'buy_then_transfer' => 'Comprou e transferiu logo em seguida',
        'staff_large_adjust' => 'Ajuste grande de coins pela equipe',
        'staff_related_adjust' => 'Equipe deu coins para conta ligada a ela',
        'bazaar_shared_ip' => 'Lance no Bazaar do mesmo IP do vendedor',
        'dispute' => 'Pagamento contestado no Stripe',
        'account_takeover' => 'Conta mexida a partir de uma rede nova',
        'password_known' => 'Senha certa e código da 2FA errado',
        'login_stuffing' => 'Um IP tentando entrar em muitas contas',
        'login_attack' => 'Vários IPs tentando entrar numa conta',
        'staff_new_network' => 'Equipe entrando de uma rede nova',
        'new_country' => 'Login de um país novo',
        'shared_login_ip' => 'Muitas contas no mesmo IP',
    ];

    /** Regras de App\Support\LoginDetector: quem atende a conta também vê estas na ficha dela. */
    public const LOGIN_RULES = ['account_takeover', 'password_known', 'login_stuffing', 'login_attack', 'staff_new_network', 'new_country', 'shared_login_ip'];

    public const SEVERITIES = ['danger' => 'Grave', 'warning' => 'Atenção', 'info' => 'Conferir'];

    public const STATUSES = ['open' => 'Em aberto', 'resolved' => 'Resolvido', 'dismissed' => 'Falso positivo'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array', 'handled_at' => 'datetime'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'handled_by');
    }

    public function scopeOpen(Builder $query): void
    {
        $query->where('status', 'open');
    }

    /**
     * Cria o alerta se essa situação ainda não gerou um. Devolve null quando já existia.
     *
     * @param  array<string, string|int>  $details  rótulo => valor, mostrados na tela
     */
    public static function raise(string $rule, string $key, ?int $accountId, string $severity, string $title, array $details = []): ?self
    {
        $alert = self::firstOrCreate(['fingerprint' => mb_substr("{$rule}:{$key}", 0, 150)], [
            'rule' => $rule, 'account_id' => $accountId, 'severity' => $severity,
            'title' => mb_substr($title, 0, 255), 'details' => $details,
        ]);

        return $alert->wasRecentlyCreated ? $alert : null;
    }

    public function ruleLabel(): string
    {
        return self::RULES[$this->rule] ?? $this->rule;
    }

    public function severityLabel(): string
    {
        return self::SEVERITIES[$this->severity] ?? $this->severity;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
