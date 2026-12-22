<?php

namespace App\Http\Controllers;

use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Models\TempPassword;
use App\Support\TrustedDevices;
use App\Support\UserAgent;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Alterar senha / e-mail, sessões ativas e senha temporária. */
class AccountSecurityController extends Controller
{
    private const TEMP_HOURS = [1, 6, 24, 72];

    // ------------------------------------------------------------ senha

    public function password()
    {
        return view('account.security.password');
    }

    public function updatePassword(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed', 'different:current_password'],
            'logout_others' => ['nullable', 'boolean'],
        ], ['password.different' => 'A nova senha deve ser diferente da atual.']);

        if (! $account->checkPassword($data['current_password'])) {
            return back()->withErrors(['current_password' => 'Senha atual incorreta.']);
        }

        $account->password = Account::hashPassword($data['password']);
        $account->save();
        AccountEvent::record($account->id, 'password_change');
        // Senha nova: nenhum aparelho continua "confiável" (Trusted Device do client).
        TrustedDevices::forgetAll($account->id);

        if ($request->boolean('logout_others', true)) {
            $this->endOtherSessions($request);
        }

        return back()->with('status', 'Senha alterada com sucesso.');
    }

    // ------------------------------------------------------------ e-mail

    public function email()
    {
        return view('account.security.email');
    }

    public function updateEmail(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'confirmed', Rule::unique('canary.accounts', 'email')->ignore($account->id)],
            'password' => ['required', 'string'],
        ], [
            'email.unique' => 'Este e-mail já está em uso por outra conta.',
            'email.confirmed' => 'Os e-mails não conferem.',
        ], ['email' => 'novo e-mail']);

        if (! $account->checkPassword($data['password'])) {
            return back()->withInput($request->except('password'))->withErrors(['password' => 'Senha incorreta.']);
        }
        if (strcasecmp($data['email'], $account->email) === 0) {
            return back()->withInput($request->except('password'))->withErrors(['email' => 'Este já é o e-mail da conta.']);
        }

        $old = $account->email;
        $account->email = $data['email'];
        $account->save();
        AccountEvent::record($account->id, 'email_change', "{$old} → {$account->email}");

        return redirect()->route('account.manage')->with('status', 'E-mail alterado com sucesso.');
    }

    // ------------------------------------------------------------ sessões

    public function sessions(Request $request)
    {
        $current = $request->session()->getId();
        $sessions = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $request->user()->id)->orderByDesc('last_activity')->get()
            ->map(fn ($s) => (object) [
                'id' => $s->id,
                'ip' => $s->ip_address,
                'agent' => UserAgent::describe((string) $s->user_agent),
                'mobile' => (bool) preg_match('/Mobile|Android|iPhone|iPad/i', (string) $s->user_agent),
                'last' => Carbon::createFromTimestamp($s->last_activity),
                'current' => $s->id === $current,
            ]);

        $clientSessions = DB::connection('canary')->table('account_sessions')
            ->where('account_id', $request->user()->id)->where('expires', '>', time())->count();

        return view('account.security.sessions', compact('sessions', 'clientSessions'));
    }

    public function destroySession(Request $request, string $id)
    {
        abort_if($id === $request->session()->getId(), 422);
        DB::table(config('session.table', 'sessions'))->where('user_id', $request->user()->id)->where('id', $id)->delete();

        return back()->with('status', 'Sessão encerrada.');
    }

    public function destroyOtherSessions(Request $request)
    {
        $this->endOtherSessions($request);
        AccountEvent::record($request->user()->id, 'sessions_end');

        return back()->with('status', 'Todas as outras sessões foram encerradas.');
    }

    // ------------------------------------------------------------ senha temporária

    public function tempPassword(Request $request)
    {
        return view('account.security.temp-password', [
            'temp' => TempPassword::find($request->user()->id),
            'hours' => self::TEMP_HOURS,
        ]);
    }

    public function issueTempPassword(Request $request)
    {
        $data = $request->validate(['hours' => ['required', 'integer', Rule::in(self::TEMP_HOURS)]]);
        $plain = TempPassword::issue($request->user()->id, (int) $data['hours']);
        AccountEvent::record($request->user()->id, 'temp_password', "Vale por {$data['hours']} h.");

        return redirect()->route('account.temp-password')->with('temp_plain', $plain)
            ->with('status', 'Senha temporária gerada. Copie agora: ela não será mostrada de novo.');
    }

    public function revokeTempPassword(Request $request)
    {
        if (TempPassword::where('account_id', $request->user()->id)->delete()) {
            AccountEvent::record($request->user()->id, 'temp_password_off');
        }

        return back()->with('status', 'Senha temporária cancelada.');
    }

    // ------------------------------------------------------------

    /** Encerra as outras sessões do site e todas as sessões do client (o jogador precisa logar de novo). */
    private function endOtherSessions(Request $request): void
    {
        $id = $request->user()->id;
        DB::table(config('session.table', 'sessions'))->where('user_id', $id)->where('id', '!=', $request->session()->getId())->delete();
        DB::connection('canary')->table('account_sessions')->where('account_id', $id)->delete();
    }
}
