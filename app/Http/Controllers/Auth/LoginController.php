<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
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
            throw ValidationException::withMessages(['login' => 'Conta ou senha incorretos.']);
        }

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
