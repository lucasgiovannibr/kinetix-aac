<?php

namespace App\Http\Controllers;

use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Support\RecoveryKey;
use App\Support\Totp;
use App\Support\TwoFactor;
use Illuminate\Http\Request;

/**
 * Ativar/desativar o 2FA em Gerenciar Conta. O passo atual fica na sessão (2fa_step):
 * app_key → app_qr (app autenticador) ou email_intro → email_code (e-mail).
 */
class TwoFactorController extends Controller
{
    private function back(?string $status = null)
    {
        $r = redirect()->to(route('account.manage').'#2fa');

        return $status ? $r->with('status', $status) : $r;
    }

    public function start(Request $request)
    {
        $method = $request->input('method');
        abort_unless(in_array($method, ['app', 'email'], true), 404);
        abort_if(TwoFactor::method($request->user()->id), 409);
        session(['2fa_step' => $method === 'app' ? 'app_key' : 'email_intro']);
        session()->forget('2fa_secret');

        return $this->back();
    }

    public function cancel()
    {
        session()->forget(['2fa_step', '2fa_secret']);

        return $this->back();
    }

    /** App: a Recovery Key é exigida antes (é ela que recupera a conta se o celular for perdido). */
    public function appKey(Request $request)
    {
        $key = implode('', array_map('strval', (array) $request->input('key', [])));
        if (! RecoveryKey::matches($request->user()->id, $key)) {
            return $this->back()->withErrors(['twofa' => 'Recovery Key incorreta.']);
        }
        session(['2fa_step' => 'app_qr', '2fa_secret' => Totp::newSecret()]);

        return $this->back();
    }

    public function appConfirm(Request $request)
    {
        $secret = session('2fa_secret');
        abort_unless(session('2fa_step') === 'app_qr' && $secret, 409);
        $step = Totp::verify($secret, (string) $request->input('code'));
        if ($step === null) {
            return $this->back()->withErrors(['twofa' => 'Código incorreto. Confira o horário do celular e tente de novo.']);
        }
        TwoFactor::enable($request->user()->id, 'app', $secret, $step);
        AccountEvent::record($request->user()->id, 'two_factor_on', 'Pelo aplicativo autenticador.');
        session()->forget(['2fa_step', '2fa_secret']);

        return $this->back('Autenticação por aplicativo ativada.');
    }

    public function emailRequest(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        abort_unless(in_array(session('2fa_step'), ['email_intro', 'email_code'], true), 409);
        TwoFactor::sendEmailCode($account, 'enable');
        session(['2fa_step' => 'email_code']);

        return $this->back("Enviamos um código para {$account->email}.");
    }

    public function emailConfirm(Request $request)
    {
        abort_unless(session('2fa_step') === 'email_code', 409);
        if (! TwoFactor::checkEmailCode($request->user(), 'enable', (string) $request->input('code'))) {
            return $this->back()->withErrors(['twofa' => 'Código incorreto ou expirado.']);
        }
        TwoFactor::enable($request->user()->id, 'email');
        AccountEvent::record($request->user()->id, 'two_factor_on', 'Por código no e-mail.');
        session()->forget('2fa_step');

        return $this->back('Autenticação por e-mail ativada.');
    }

    /** Desativar pede a senha e um código do método ativo. */
    public function disableRequest(Request $request)
    {
        abort_unless(TwoFactor::method($request->user()->id) === 'email', 409);
        TwoFactor::sendEmailCode($request->user(), 'login');

        return $this->back('Enviamos um código para o seu e-mail.');
    }

    public function disable(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        if (! $account->checkPassword((string) $request->input('password'))) {
            return $this->back()->withErrors(['twofa' => 'Senha incorreta.']);
        }
        if (! TwoFactor::check($account, (string) $request->input('code'))) {
            return $this->back()->withErrors(['twofa' => 'Código incorreto ou expirado.']);
        }
        TwoFactor::disable($account->id);
        AccountEvent::record($account->id, 'two_factor_off');

        return $this->back('Autenticação de dois fatores desativada.');
    }
}
