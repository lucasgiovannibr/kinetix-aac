<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'min:3', 'max:32', 'regex:/^[A-Za-z0-9]+$/',
                Rule::unique('canary.accounts', 'name'),
            ],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('canary.accounts', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'name.regex' => 'Use apenas letras e números no nome da conta.',
            'name.unique' => 'Este nome de conta já está em uso.',
            'email.unique' => 'Este e-mail já está cadastrado.',
            'terms.accepted' => 'Você precisa aceitar os termos.',
        ]);

        $account = Account::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Account::hashPassword($data['password']),
            'creation' => time(),
        ]);

        AccountEvent::record($account->id, 'register', 'Pelo site.');
        Auth::login($account);
        $request->session()->regenerate();

        return redirect('/account');
    }
}
