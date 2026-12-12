<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletion;
use App\Models\AccountEvent;
use App\Models\Canary\Account;
use App\Support\AccountBadges;
use App\Support\Guilds;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Badges da conta e exclusão da conta. */
class AccountExtrasController extends Controller
{
    public function badges(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        return view('account.badges', [
            'unlocked' => AccountBadges::unlocked($account),
            'hidden' => DB::table('account_badge_hidden')->where('account_id', $account->id)->pluck('badge_id')->map(fn ($v) => (int) $v)->all(),
        ]);
    }

    public function saveBadges(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        $unlocked = AccountBadges::unlocked($account);
        $shown = array_map('intval', (array) $request->input('visible', []));

        DB::transaction(function () use ($account, $unlocked, $shown) {
            DB::table('account_badge_hidden')->where('account_id', $account->id)->delete();
            $rows = array_map(fn ($id) => ['account_id' => $account->id, 'badge_id' => $id], array_values(array_diff($unlocked, $shown)));
            if ($rows) {
                DB::table('account_badge_hidden')->insert($rows);
            }
        });

        return redirect()->route('account.manage')->with('status', 'Badges atualizadas.');
    }

    public function terminate(Request $request)
    {
        return view('account.terminate', [
            'scheduled' => AccountDeletion::where('account_id', $request->user()->id)->first(),
            'days' => (int) config('ot.account_deletion_days'),
            'characters' => DB::connection('canary')->table('players')->where('account_id', $request->user()->id)->where('deletion', 0)->orderBy('name')->get(['name', 'level']),
        ]);
    }

    public function requestTermination(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();
        $request->validate(
            ['password' => ['required', 'string'], 'confirm' => ['accepted']],
            ['password.required' => 'Digite a senha da conta.', 'confirm.accepted' => 'Marque a confirmação para continuar.']
        );
        if (! $account->checkPassword($request->input('password'))) {
            return back()->withErrors(['password' => 'Senha incorreta.']);
        }
        if (AccountDeletion::where('account_id', $account->id)->exists()) {
            return back()->withErrors(['password' => 'A exclusão desta conta já foi solicitada.']);
        }
        $playerIds = DB::connection('canary')->table('players')->where('account_id', $account->id)->pluck('id');
        if (DB::connection('canary')->table('character_auctions')->whereIn('player_id', $playerIds)->whereIn('status', [0, 1, 2])->exists()) {
            return back()->withErrors(['password' => 'Há personagens desta conta em leilão no Char Bazaar.']);
        }
        if (DB::connection('canary')->table('character_auctions')->where('bidder_account_id', $account->id)->whereIn('status', [1, 2])->exists()) {
            return back()->withErrors(['password' => 'Esta conta está vencendo um leilão no Char Bazaar. Aguarde o leilão terminar.']);
        }
        if ($guild = Guilds::ledBy($playerIds)) {
            return back()->withErrors(['password' => "Um personagem desta conta é líder da guilda {$guild}. Passe a liderança ou dissolva a guilda antes de excluir a conta."]);
        }

        $deleteAt = now()->addDays(max(1, (int) config('ot.account_deletion_days')));
        AccountDeletion::create(['account_id' => $account->id, 'delete_at' => $deleteAt, 'ip' => $request->ip()]);
        AccountEvent::record($account->id, 'deletion_request', 'Marcada para '.$deleteAt->format('d/m/Y H:i').'.');

        return redirect()->route('account.terminate')->with('status', 'Exclusão da conta agendada. Você pode cancelar até a data marcada.');
    }

    public function cancelTermination(Request $request)
    {
        if (AccountDeletion::where('account_id', $request->user()->id)->delete()) {
            AccountEvent::record($request->user()->id, 'deletion_cancel');
        }

        return redirect()->route('account.manage')->with('status', 'A exclusão da conta foi cancelada.');
    }
}
