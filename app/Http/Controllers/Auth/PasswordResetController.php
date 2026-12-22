<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Support\TrustedDevices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;

class PasswordResetController extends Controller
{
    public function request()
    {
        return view('auth.recover');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);

        Password::sendResetLink($request->only('email'));

        // Resposta idêntica exista ou não a conta, para não vazar quais e-mails estão cadastrados.
        return back()->with('status', 'Se este e-mail estiver cadastrado, enviamos um link para redefinir a senha.');
    }

    public function form(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (Account $account, string $password) {
                $account->password = Account::hashPassword($password);
                $account->save();
                AccountEvent::record($account->id, 'password_reset');
                // Senha nova: nenhum aparelho continua "confiável" (Trusted Device do client).
                TrustedDevices::forgetAll($account->id);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'Link inválido ou expirado. Solicite um novo.']);
        }

        return redirect('/login')->with('status', 'Senha redefinida. Você já pode entrar.');
    }
}
