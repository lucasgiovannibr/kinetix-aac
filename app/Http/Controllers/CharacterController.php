<?php

namespace App\Http\Controllers;

use App\Models\Canary\Account;
use App\Models\Canary\Player;
use App\Models\Canary\PlayerOnline;
use App\Models\CharacterDeletion;
use App\Models\CharacterOption;
use App\Support\CharacterCreator;
use App\Support\WorldInfo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Criar, editar e excluir personagens pelo site (área da conta). */
class CharacterController extends Controller
{
    public function create(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        return view('account.characters.create', [
            'limitReached' => CharacterCreator::limitReached($account->id),
            'max' => (int) config('ot.account_creation.max_characters'),
            'count' => $account->players()->where('deletion', 0)->count(),
            'world' => WorldInfo::get(),
        ]);
    }

    public function store(Request $request)
    {
        /** @var Account $account */
        $account = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string'],
            'sex' => ['required', 'in:male,female'],
        ], ['name.required' => 'Digite um nome para o personagem.']);

        // Normaliza espaços repetidos antes de validar com as regras do client.
        $name = trim(preg_replace('/\s+/', ' ', $data['name']));

        if ($error = CharacterCreator::nameErrorPt($name)) {
            return back()->withInput()->withErrors(['name' => $error]);
        }
        if (CharacterCreator::limitReached($account->id)) {
            return back()->withInput()->withErrors(['name' => 'Você atingiu o limite de personagens desta conta.']);
        }

        DB::connection('canary')->transaction(fn () => CharacterCreator::insert($account->id, $name, $data['sex'] === 'female'));

        return redirect()->route('account')->with('status', "Personagem {$name} criado! Entre pelo client para começar a jogar.");
    }

    public function edit(Request $request, int $player)
    {
        $character = $this->character($request, $player);

        return view('account.characters.edit', [
            'character' => $character,
            'option' => CharacterOption::find($character->id),
            'online' => PlayerOnline::where('player_id', $character->id)->exists(),
        ]);
    }

    public function update(Request $request, int $player)
    {
        $character = $this->character($request, $player);

        $data = $request->validate([
            'comment' => ['nullable', 'string', 'max:255'],
            'hidden' => ['nullable', 'boolean'],
            'main' => ['nullable', 'boolean'],
        ], ['comment.max' => 'O comentário pode ter no máximo 255 caracteres.']);

        DB::connection('canary')->table('players')->where('id', $character->id)
            ->update(['comment' => trim((string) ($data['comment'] ?? ''))]);

        $option = CharacterOption::firstOrNew(['player_id' => $character->id], ['account_id' => $character->account_id]);
        $option->hidden = $request->boolean('hidden');
        if ($request->boolean('main') && ! $option->main) {
            CharacterOption::where('account_id', $character->account_id)->update(['main' => false]);
        }
        $option->main = $request->boolean('main');
        $option->save();

        return redirect()->route('account.characters.edit', $character->id)->with('status', 'Personagem atualizado.');
    }

    /** Tela de confirmação da exclusão. */
    public function delete(Request $request, int $player)
    {
        $character = $this->character($request, $player);

        return view('account.characters.delete', [
            'character' => $character,
            'scheduled' => CharacterDeletion::where('player_id', $character->id)->first(),
            'days' => (int) config('ot.account_creation.deletion_days'),
        ]);
    }

    /** Agenda a exclusão: o personagem continua jogável até a data, e pode ser cancelada antes. */
    public function destroy(Request $request, int $player)
    {
        $character = $this->character($request, $player);
        /** @var Account $account */
        $account = $request->user();

        $request->validate(['password' => ['required', 'string']], ['password.required' => 'Digite a senha da conta para confirmar.']);
        if (! $account->checkPassword($request->input('password'))) {
            return back()->withErrors(['password' => 'Senha incorreta.']);
        }
        if (CharacterDeletion::where('player_id', $character->id)->exists()) {
            return back()->withErrors(['password' => 'Este personagem já está agendado para exclusão.']);
        }
        if (DB::connection('canary')->table('character_auctions')->where('player_id', $character->id)->whereIn('status', [0, 1, 2])->exists()) {
            return back()->withErrors(['password' => 'Este personagem está em leilão no Char Bazaar.']);
        }

        $deleteAt = now()->addDays(max(0, (int) config('ot.account_creation.deletion_days')));
        CharacterDeletion::create(['player_id' => $character->id, 'account_id' => $account->id, 'delete_at' => $deleteAt]);
        if ($deleteAt->isPast() || $deleteAt->isCurrentMinute()) {
            CharacterDeletion::processDue();
        }

        return redirect()->route('account')->with('status', "{$character->name} foi agendado para exclusão em ".$deleteAt->setTimezone(config('app.timezone'))->format('d/m/Y H:i').'. Você pode cancelar até lá.');
    }

    public function cancelDeletion(Request $request, int $player)
    {
        $character = $this->character($request, $player);
        CharacterDeletion::where('player_id', $character->id)->where('account_id', $request->user()->id)->delete();

        return redirect()->route('account')->with('status', "A exclusão de {$character->name} foi cancelada.");
    }

    private function character(Request $request, int $player): Player
    {
        /** @var Account $account */
        $account = $request->user();

        return $account->players()->where('id', $player)->where('deletion', 0)->firstOrFail();
    }
}
