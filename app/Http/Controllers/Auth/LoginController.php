<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Support\TwoFactor;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        try {
            $account = Account::where('email', $data['login'])
                ->orWhere('name', $data['login'])
                ->first();
        } catch (QueryException) {
            throw ValidationException::withMessages([
                'login' => 'Servidor de contas indisponível no momento. Tente novamente em instantes.',
            ]);
        }

        // Calcula o hash mesmo sem conta, para não revelar por tempo de resposta se ela existe.
        $valid = $account
            ? $account->checkPassword($data['password'])
            : ! hash_equals(Account::hashPassword('x'), Account::hashPassword($data['password']));

        if (! $account || ! $valid) {
            if ($account) {
                AccountEvent::record($account->id, 'login_failed', 'Senha errada no site.');
            }
            throw ValidationException::withMessages(['login' => 'Conta ou senha incorretos.']);
        }

        // Conta com 2FA: guarda a conta na sessão e pede o código antes de entrar.
        if ($method = TwoFactor::method($account->id)) {
            $request->session()->regenerate();
            $request->session()->put('2fa_login', ['id' => $account->id, 'until' => time() + 600]);
            if ($method === 'email') {
                TwoFactor::sendEmailCode($account, 'login');
            }

            return redirect()->route('login.2fa');
        }

        Auth::login($account);
        $request->session()->regenerate();

        return redirect()->intended('/account');
    }

    private function pendingAccount(Request $request): ?Account
    {
        $pending = $request->session()->get('2fa_login');

        return $pending && $pending['until'] > time() ? Account::find($pending['id']) : null;
    }

    public function twoFactor(Request $request)
    {
        $account = $this->pendingAccount($request) ?? abort(redirect()->route('login'));

        return view('auth.two-factor', ['method' => TwoFactor::method($account->id), 'email' => $account->email]);
    }

    public function twoFactorVerify(Request $request)
    {
        $account = $this->pendingAccount($request);
        if (! $account) {
            return redirect()->route('login')->withErrors(['login' => 'O tempo para digitar o código acabou. Entre de novo.']);
        }
        if ($request->boolean('resend')) {
            TwoFactor::sendEmailCode($account, 'login');

            return back()->with('status', 'Enviamos um novo código.');
        }
        if (! TwoFactor::check($account, (string) $request->input('code'))) {
            AccountEvent::record($account->id, 'code_failed', 'No site.');

            return back()->withErrors(['code' => 'Código incorreto ou expirado.']);
        }

        $request->session()->forget('2fa_login');
        Auth::login($account);
        $request->session()->regenerate();

        return redirect()->intended('/account');
    }

    public function destroy(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/news');
    }
}
