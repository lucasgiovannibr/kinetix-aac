<?php

namespace App\Support;

use App\Models\Canary\Account;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/** Autenticação de dois fatores da conta (app autenticador ou código por e-mail). */
class TwoFactor
{
    public static function method(int $accountId): ?string
    {
        return DB::table('account_two_factor')->where('account_id', $accountId)->value('method');
    }

    public static function enable(int $accountId, string $method, ?string $secret = null, int $step = 0): void
    {
        DB::table('account_two_factor')->updateOrInsert(['account_id' => $accountId], [
            'method' => $method, 'secret' => $secret ? Crypt::encryptString($secret) : null,
            'last_step' => $step, 'created_at' => now(), 'updated_at' => now(),
        ]);
        // Pendência "ativar a 2FA" pedida pela equipe: resolve na hora.
        AccountRequirements::syncTwoFactor($accountId);
        // A 2FA nova vale para todos: um aparelho confiado antes dela não a pula.
        TrustedDevices::forgetAll($accountId);
    }

    public static function disable(int $accountId): void
    {
        DB::table('account_two_factor')->where('account_id', $accountId)->delete();
        // Sem 2FA, nenhum aparelho continua "confiável" (Trusted Device do client).
        TrustedDevices::forgetAll($accountId);
    }

    /** Envia um código de 6 dígitos por e-mail (válido por 10 minutos). Reenvio no máximo a cada 60 s. */
    public static function sendEmailCode(Account $account, string $purpose): bool
    {
        $key = "2fa:{$purpose}:{$account->id}";
        if (Cache::has("{$key}:sent")) {
            return false;
        }
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($key, ['hash' => hash('sha256', $code), 'tries' => 0], now()->addMinutes(10));
        Cache::put("{$key}:sent", true, 60);

        $server = config('ot.name');
        Mail::raw("Seu código de verificação do {$server}: {$code}\n\nEle vale por 10 minutos. Se não foi você quem pediu, troque a sua senha.", function ($m) use ($account, $server) {
            $m->to($account->email)->subject("{$server} - código de verificação");
        });

        return true;
    }

    /** Há um código por e-mail ainda válido (o client 15.40 o chama de `haspendingcode`). */
    public static function hasPendingEmailCode(Account $account, string $purpose): bool
    {
        return Cache::has("2fa:{$purpose}:{$account->id}");
    }

    /** Desfaz um envio que falhou, para poder pedir outro sem esperar. */
    public static function forgetEmailCode(Account $account, string $purpose): void
    {
        Cache::forget("2fa:{$purpose}:{$account->id}");
        Cache::forget("2fa:{$purpose}:{$account->id}:sent");
    }

    /** Confere o código enviado por e-mail. Depois de 5 erros o código deixa de valer. */
    public static function checkEmailCode(Account $account, string $purpose, string $code): bool
    {
        $key = "2fa:{$purpose}:{$account->id}";
        $data = Cache::get($key);
        if (! $data) {
            return false;
        }
        if (hash_equals($data['hash'], hash('sha256', preg_replace('/\D/', '', $code)))) {
            Cache::forget($key);
            Cache::forget("{$key}:sent");

            return true;
        }
        $data['tries']++;
        $data['tries'] >= 5 ? Cache::forget($key) : Cache::put($key, $data, now()->addMinutes(10));

        return false;
    }

    /** Confere o código do app (sem aceitar o mesmo código duas vezes). */
    public static function checkAppCode(int $accountId, string $code): bool
    {
        $row = DB::table('account_two_factor')->where('account_id', $accountId)->where('method', 'app')->first();
        if (! $row || ! $row->secret) {
            return false;
        }
        $step = Totp::verify(Crypt::decryptString($row->secret), $code);
        if ($step === null || $step <= (int) $row->last_step) {
            return false;
        }

        return (bool) DB::table('account_two_factor')->where('account_id', $accountId)->where('last_step', '<', $step)->update(['last_step' => $step]);
    }

    /** Confere o código de login, qualquer que seja o método ativo. */
    public static function check(Account $account, string $code): bool
    {
        return match (self::method($account->id)) {
            'app' => self::checkAppCode($account->id, $code),
            'email' => self::checkEmailCode($account, 'login', $code),
            default => true,
        };
    }
}
