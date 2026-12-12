<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Support\RecoveryKey;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** "Perdeu a Conta?" com Recovery Key: troca a senha sem precisar do e-mail. A chave vale uma vez. */
class RecoveryKeyResetController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'account' => ['required', 'string'],
            'recovery_key' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
        ], ['account.required' => 'Digite o nome da conta.', 'recovery_key.required' => 'Digite a Recovery Key.']);

        $account = Account::where('name', $data['account'])->first();
        if (! $account || ! RecoveryKey::matches($account->id, $data['recovery_key'])) {
            return back()->withInput($request->only('account'))->withErrors(['recovery_key' => 'Conta ou Recovery Key incorretas.']);
        }

        $account->password = Account::hashPassword($data['password']);
        $account->save();
        DB::table('account_recovery_keys')->where('account_id', $account->id)->update(['used_at' => now(), 'reveal' => null, 'updated_at' => now()]);
        // A Recovery Key também remove o 2FA: é o caminho de quem perdeu o celular ou o acesso ao e-mail.
        TwoFactor::disable($account->id);
        AccountEvent::record($account->id, 'recovery_key', 'A verificação em duas etapas também foi desligada, se estava ativa.');
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $account->id)->delete();
        }

        return redirect()->route('login')->with('status', 'Senha alterada e autenticação de dois fatores removida. A Recovery Key usada deixou de valer; compre outra na sua conta se quiser.');
    }
}
