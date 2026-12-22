<?php

namespace App\Support;

use App\Models\TrustedDevice;
use Throwable;

/**
 * "Trusted Device" do login do client 15.40 (caixa da janela de dois fatores; ajuda oficial: "Skip two-factor
 * authentication for the next 30 days?"). O client manda o `trusteddevicetoken` guardado em cada login; um token
 * válido dispensa a verificação em duas etapas e a verificação de aparelho novo.
 *
 * Tabela `account_trusted_devices` do Canary (migração 67). Sem a tabela (migração ainda não rodada), nada quebra:
 * nenhum token vale e nenhum é criado.
 */
class TrustedDevices
{
    /** Dias de validade, do texto oficial `request_two_factor_trusted_device_help`. */
    public const DAYS = 30;

    /** Aparelhos guardados por conta: o mais antigo sai quando passa disso. */
    private const MAX_PER_ACCOUNT = 20;

    /** O token confere com a conta e ainda vale; marca o último uso. */
    public static function check(int $accountId, string $token): bool
    {
        if (! preg_match('/^[0-9a-f]{64}$/', $token)) {
            return false;
        }

        return (bool) rescue(function () use ($accountId, $token) {
            $device = TrustedDevice::where('token_hash', hash('sha256', $token))
                ->where('account_id', $accountId)
                ->where('expires_at', '>', time())
                ->first();
            if (! $device) {
                return false;
            }
            $device->update(['last_used_at' => time()]);

            return true;
        }, false, false);
    }

    /** Cria um token novo para a conta e devolve o texto dele (só o hash fica no banco); null sem a tabela. */
    public static function issue(int $accountId): ?string
    {
        try {
            $token = bin2hex(random_bytes(32));
            $now = time();
            TrustedDevice::where('account_id', $accountId)->where('expires_at', '<=', $now)->delete();
            TrustedDevice::create([
                'account_id' => $accountId,
                'token_hash' => hash('sha256', $token),
                'created_at' => $now,
                'expires_at' => $now + self::DAYS * 86400,
                'last_used_at' => $now,
            ]);

            $keep = TrustedDevice::where('account_id', $accountId)->orderByDesc('id')->limit(self::MAX_PER_ACCOUNT)->pluck('id');
            TrustedDevice::where('account_id', $accountId)->whereNotIn('id', $keep)->delete();

            return $token;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    /** Tira a confiança de todos os aparelhos da conta (ao desligar a 2FA ou trocar a senha). */
    public static function forgetAll(int $accountId): void
    {
        rescue(fn () => TrustedDevice::where('account_id', $accountId)->delete(), null, false);
    }
}
