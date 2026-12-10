<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\AccountNote;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Notas internas da equipe na ficha da conta: escrever, fixar e apagar. Quem consulta contas pode escrever. */
class AccountNoteController extends Controller
{
    public function store(Request $request, Account $account): RedirectResponse
    {
        $this->authorizeNotes();
        $data = $request->validate(['body' => ['required', 'string', 'min:3', 'max:2000'], 'pinned' => ['boolean']], [], ['body' => 'nota']);

        $note = AccountNote::create([
            'account_id' => $account->id, 'body' => $data['body'], 'pinned' => $request->boolean('pinned'), 'created_by' => $request->user()->id,
        ]);
        StaffAuditLog::record('note.create', ['type' => 'account', 'id' => $account->id, 'label' => $account->name], null, ['note' => $note->id]);

        return $this->back($account, 'Nota salva. O jogador não vê.');
    }

    public function pin(AccountNote $note): RedirectResponse
    {
        $this->authorizeNotes();
        $note->update(['pinned' => ! $note->pinned]);

        return $this->back($note->account_id, $note->pinned ? 'Nota fixada: aparece no topo da ficha e nos tickets desta conta.' : 'Nota desafixada.');
    }

    public function destroy(Request $request, AccountNote $note): RedirectResponse
    {
        $this->authorizeNotes();
        abort_unless($note->canBeDeletedBy($request->user()), 403, 'Só quem escreveu a nota pode apagar.');

        $note->delete();
        StaffAuditLog::record('note.delete', ['type' => 'account', 'id' => $note->account_id], null, ['body' => mb_substr($note->body, 0, 255)]);

        return $this->back($note->account_id, 'Nota apagada.');
    }

    private function authorizeNotes(): void
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());
    }

    private function back(Account|int $account, string $status): RedirectResponse
    {
        return redirect()->route('admin.players.show', is_int($account) ? $account : $account->id)->with('status', $status);
    }
}
