<?php

namespace App\Support;

use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Models\Canary\Player;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Login Confirmation" do client 15.40. Regra oficial (notícia do tibia.com): a conta sem 2FA que passou 12 meses ou
 * mais sem login pede, depois da senha certa, um código enviado ao e-mail principal, ao secundário ou por SMS. Aqui
 * só há o e-mail principal. As mensagens são as do client.en.qm.
 *
 * ASSUMED(15.40): o limite de códigos por dia, o endereço mascarado e que só o login do jogo conta (se o do site
 * contasse, bastaria entrar no site antes para escapar do código).
 */
class LoginConfirmation
{
    private const PURPOSE = 'confirm';

    private const MAX_CODES_PER_DAY = 5;

    public static function isNeeded(Account $account): bool
    {
        $days = (int) config('ot.client.login_confirmation_days');
        if ($days <= 0) {
            return false;
        }
        $last = max(
            (int) Player::where('account_id', $account->id)->max('lastlogin'),
            (int) $account->creation,
            (int) AccountEvent::where('account_id', $account->id)->where('type', 'game_login')->latest('created_at')->first()?->created_at?->timestamp,
        );

        return $last > 0 && time() - $last >= $days * 86400;
    }

    /** @return array{0: bool, 1: string} se o código saiu e a resposta oficial */
    public static function send(Account $account, string $method): array
    {
        if ($method === 'sms') {
            return [false, 'The SMS service is currently not available. Please try again later!'];
        }
        $count = "login-confirmation:{$account->id}:count";
        if ((int) Cache::get($count, 0) >= self::MAX_CODES_PER_DAY) {
            return [false, 'You have requested too many login codes. Please wait at least 24 hours before trying again.'];
        }
        $failed = [false, 'The login code could not be sent. Please try again later.'];
        if ($method !== 'emailPrimary') {
            return $failed;
        }
        try {
            if (! TwoFactor::sendEmailCode($account, self::PURPOSE)) {
                return [false, "You have already requested a login code a few minutes ago. Please check your SMS messages or your email account's spam/junk folder.\nIf you did not receive our message, please try again later."];
            }
        } catch (Throwable $e) {
            report($e);
            TwoFactor::forgetEmailCode($account, self::PURPOSE);

            return $failed;
        }
        Cache::add($count, 0, now()->addDay());
        Cache::increment($count);

        return [true, 'A new login code has been sent to you.'];
    }

    public static function hasPendingCode(Account $account): bool
    {
        return TwoFactor::hasPendingEmailCode($account, self::PURPOSE);
    }

    /** @return string|null null quando o código confere, senão a mensagem oficial */
    public static function check(Account $account, string $token, string $code): ?string
    {
        if (! hash_equals(self::token($account), $token) || ! self::hasPendingCode($account)) {
            return 'This login code is no longer valid. Please request a new one.';
        }
        if (! TwoFactor::checkEmailCode($account, self::PURPOSE, $code)) {
            return 'The login code you entered is incorrect. Please try again.';
        }
        Cache::forget("login-confirmation:{$account->id}:token");

        return null;
    }

    /** Liga os pedidos da mesma confirmação (`loginconfirmationtoken`). */
    public static function token(Account $account): string
    {
        return Cache::remember("login-confirmation:{$account->id}:token", now()->addHour(), fn () => Str::random(40));
    }

    /** "jogador@exemplo.com" => "jo*****@exemplo.com" */
    public static function mask(string $email): string
    {
        [$name, $domain] = explode('@', $email, 2) + [1 => ''];

        return mb_substr($name, 0, min(2, mb_strlen($name) - 1)).'*****@'.$domain;
    }
}
