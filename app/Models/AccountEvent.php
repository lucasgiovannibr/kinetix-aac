<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Algo que o próprio jogador fez no acesso da conta (login, troca de senha, 2FA...), com IP e navegador.
 * Aparece no Histórico da ficha da conta. O que a equipe faz fica no StaffAuditLog.
 */
class AccountEvent extends Model
{
    public const UPDATED_AT = null;

    /** Código => [texto, ícone, cor, grupo do histórico (AccountTimeline::GROUPS)]. */
    public const TYPES = [
        'login' => ['Entrou no site', 'log-in', 'neutral', 'access'],
        'game_login' => ['Entrou pelo client do jogo', 'gamepad-2', 'neutral', 'access'],
        'login_failed' => ['Tentativa de login recusada', 'lock', 'warning', 'access'],
        'code_failed' => ['Senha certa, mas código da verificação em duas etapas errado', 'shield-alert', 'warning', 'access'],
        'sessions_end' => ['Encerrou as outras sessões', 'log-out', 'neutral', 'access'],
        'register' => ['Conta criada', 'user-plus', 'success', 'security'],
        'password_change' => ['Trocou a senha', 'key-round', 'info', 'security'],
        'password_reset' => ['Criou uma senha nova pelo link do e-mail', 'key-round', 'warning', 'security'],
        'recovery_key' => ['Trocou a senha com a Recovery Key', 'key-round', 'warning', 'security'],
        'email_change' => ['Trocou o e-mail', 'mail', 'warning', 'security'],
        'two_factor_on' => ['Ativou a verificação em duas etapas', 'shield-check', 'success', 'security'],
        'two_factor_off' => ['Desativou a verificação em duas etapas', 'shield-off', 'warning', 'security'],
        'temp_password' => ['Gerou uma senha temporária', 'timer', 'info', 'security'],
        'temp_password_off' => ['Cancelou a senha temporária', 'timer-off', 'neutral', 'security'],
        'connection_add' => ['Vinculou uma conta externa', 'link', 'info', 'security'],
        'connection_remove' => ['Desvinculou uma conta externa', 'unlink', 'neutral', 'security'],
        'deletion_request' => ['Pediu a exclusão da conta', 'trash-2', 'danger', 'security'],
        'deletion_cancel' => ['Cancelou a exclusão da conta', 'undo-2', 'success', 'security'],
        'character_create' => ['Criou um personagem', 'user-plus', 'success', 'characters'],
        'character_delete' => ['Pediu a exclusão de um personagem', 'user-x', 'danger', 'characters'],
        'character_delete_cancel' => ['Cancelou a exclusão de um personagem', 'undo-2', 'success', 'characters'],
    ];

    /** Acessos: muitos registros, guardados só pelo prazo de ot.account_events.days. */
    private const ACCESS = ['login', 'game_login', 'login_failed', 'code_failed', 'sessions_end'];

    /** Logins aceitos e recusados, para as regras de App\Support\LoginDetector. */
    public const SUCCESSFUL = ['login', 'game_login'];

    public const FAILED = ['login_failed', 'code_failed'];

    /** A mesma tentativa recusada (conta, IP e motivo) só conta uma vez neste intervalo, em minutos. */
    private const FAILED_INTERVAL = 10;

    protected $guarded = [];

    /** Registra o evento com o IP e o navegador do pedido atual. Uma falha aqui nunca impede a ação do jogador. */
    public static function record(int $accountId, string $type, ?string $detail = null): void
    {
        rescue(function () use ($accountId, $type, $detail) {
            $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();
            if (in_array($type, self::FAILED, true) && ! Cache::add('account-event:failed:'.sha1("{$type}|{$accountId}|{$request?->ip()}|{$detail}"), true, now()->addMinutes(self::FAILED_INTERVAL))) {
                return;
            }

            self::create([
                'account_id' => $accountId,
                'type' => $type,
                'detail' => $detail === null ? null : mb_substr($detail, 0, 600),
                'ip' => $request?->ip(),
                'country' => $request ? self::countryOf($request) : null,
                'user_agent' => $request?->userAgent() ? mb_substr((string) $request->userAgent(), 0, 255) : null,
            ]);
        });
    }

    /** País (2 letras) informado pelo proxy na frente do site, como o CF-IPCountry do Cloudflare. */
    private static function countryOf(Request $request): ?string
    {
        $header = (string) config('ot.account_events.country_header');
        $code = $header === '' ? '' : strtoupper((string) $request->header($header));

        return preg_match('/^[A-Z][A-Z0-9]$/', $code) && $code !== 'XX' ? $code : null;
    }

    public function scopeSuccessful(Builder $query): void
    {
        $query->whereIn('type', self::SUCCESSFUL);
    }

    /** @return list<string> tipos de um grupo do histórico */
    public static function typesOf(string $group): array
    {
        return array_keys(array_filter(self::TYPES, fn (array $type) => $type[3] === $group));
    }

    /** Apaga os acessos antigos e tira IP e navegador dos outros eventos antigos. Devolve quantos acessos saíram. */
    public static function prune(int $days): int
    {
        $limit = now()->subDays($days);
        self::where('created_at', '<', $limit)->whereNotIn('type', self::ACCESS)
            ->where(fn ($q) => $q->whereNotNull('ip')->orWhereNotNull('user_agent'))->update(['ip' => null, 'country' => null, 'user_agent' => null]);

        return self::where('created_at', '<', $limit)->whereIn('type', self::ACCESS)->delete();
    }
}
