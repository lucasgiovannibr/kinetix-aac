<?php

namespace App\Http\Controllers;

use App\Models\Canary\Account;
use App\Models\Canary\PlayerOnline;
use App\Models\CharacterOption;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function show(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $players = $account->players()->where('deletion', 0)->orderBy('name')->get();
        $online = PlayerOnline::whereIn('player_id', $players->pluck('id'))->pluck('player_id')->all();
        $options = CharacterOption::whereIn('player_id', $players->pluck('id'))->get()->keyBy('player_id');

        return view('account.show', compact('account', 'players', 'online', 'options'));
    }

    /** Oculta ou mostra o personagem na lista do client (com "Show Hidden Characters" desmarcado). */
    public function toggleHidden(Request $request, int $player)
    {
        $option = $this->option($request, $player);
        $option->hidden = ! $option->hidden;
        $option->save();

        return back()->with('status', $option->hidden ? 'Personagem oculto na lista do client.' : 'Personagem visível na lista do client.');
    }

    /** Marca o personagem principal (só um por conta) ou desmarca. */
    public function toggleMain(Request $request, int $player)
    {
        $option = $this->option($request, $player);
        $main = ! $option->main;
        if ($main) {
            CharacterOption::where('account_id', $option->account_id)->update(['main' => false]);
        }
        $option->main = $main;
        $option->save();

        return back()->with('status', $main ? 'Personagem principal definido.' : 'Personagem principal removido.');
    }

    private function option(Request $request, int $player): CharacterOption
    {
        /** @var Account $account */
        $account = $request->user();
        abort_unless($account->players()->where('id', $player)->where('deletion', 0)->exists(), 404);

        return CharacterOption::firstOrNew(['player_id' => $player], ['account_id' => $account->id, 'hidden' => false, 'main' => false]);
    }

    public function updatePassword(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed', 'different:current_password'],
        ], [
            'password.different' => 'A nova senha deve ser diferente da atual.',
        ]);

        if (! $account->checkPassword($data['current_password'])) {
            return back()->withErrors(['current_password' => 'Senha atual incorreta.']);
        }

        $account->password = Account::hashPassword($data['password']);
        $account->save();

        return back()->with('status', 'Senha alterada com sucesso.');
    }
}
