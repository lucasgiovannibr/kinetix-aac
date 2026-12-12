<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RestoreItemsRequest;
use App\Models\Canary\Account;
use App\Models\ItemRestore;
use App\Models\ItemSnapshot;
use App\Models\StaffMember;
use App\Support\ItemBackup;
use App\Support\Worlds;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Cópias dos itens de um personagem e devolução do que se perdeu. Ver pede players.view; copiar, devolver e desfazer
 * pedem players.support. Contas da equipe ficam de fora, para ninguém dar itens a si mesmo.
 */
class ItemBackupController extends Controller
{
    public function index(Account $account, int $player): View
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());
        $character = $this->character($account, $player);
        ItemBackup::checkWaiting($player);

        return view('admin.item-backups.index', [
            'accountModel' => $account,
            'character' => $character,
            'copies' => $this->copies($account, $player)->latest('taken_at')->latest('id')->paginate(20, ['id', 'taken_at', 'items', 'reason']),
            'restores' => ItemRestore::with('author')->where('player_id', $player)->latest('id')->limit(20)->get(),
            'statuses' => ItemRestore::STATUSES,
            'blocked' => ItemBackup::blocked($character),
            'canRestore' => $this->canRestore($account),
            'days' => (int) config('ot.item_backups.days'),
        ]);
    }

    public function show(Account $account, int $player, int $copy): View
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());
        $character = $this->character($account, $player);
        $snapshot = $this->copies($account, $player)->findOrFail($copy);
        $missing = ItemBackup::missing($snapshot);

        return view('admin.item-backups.show', [
            'accountModel' => $account,
            'character' => $character,
            'copy' => $snapshot,
            'missing' => $missing,
            'elsewhere' => ItemBackup::elsewhere($character, array_values(array_unique(array_column($missing, 'id')))),
            'blocked' => ItemBackup::blocked($character),
            'canRestore' => $this->canRestore($account),
        ]);
    }

    /** Cópia na hora, sem esperar a automática. */
    public function store(Account $account, int $player): RedirectResponse
    {
        $this->authorizeRestore($account);
        $created = ItemBackup::capture($this->character($account, $player), 'manual')->wasRecentlyCreated;

        return $this->back($account, $player, $created ? 'Cópia feita com os itens do último save do jogo.' : 'Os itens não mudaram desde a última cópia.');
    }

    public function restore(RestoreItemsRequest $request, Account $account, int $player, int $copy): RedirectResponse
    {
        $this->authorizeRestore($account);
        $character = $this->character($account, $player);
        $snapshot = $this->copies($account, $player)->findOrFail($copy);
        ItemBackup::checkWaiting($player);
        ItemBackup::restore($snapshot, $character, $request->chosen(), $request->validated('reason'), $request->user()->id);

        return $this->back($account, $player, "Itens colocados na caixa de entrada de {$character->name}. Eles aparecem no próximo login.");
    }

    public function undo(Request $request, Account $account, int $player, int $restore): RedirectResponse
    {
        $this->authorizeRestore($account);
        ItemBackup::undo(ItemRestore::where('player_id', $player)->where('account_id', $account->id)->findOrFail($restore), $this->character($account, $player), $request->user()->id);

        return $this->back($account, $player, 'Devolução desfeita. Os itens saíram da caixa de entrada.');
    }

    /** Só as cópias de quando o personagem já era desta conta. */
    private function copies(Account $account, int $player): Builder
    {
        return ItemSnapshot::query()->where('player_id', $player)->where('account_id', $account->id);
    }

    private function canRestore(Account $account): bool
    {
        return Gate::allows(StaffPermission::PlayersSupport->value, Worlds::default()) && ! StaffMember::where('account_id', $account->id)->exists();
    }

    private function authorizeRestore(Account $account): void
    {
        Gate::authorize(StaffPermission::PlayersSupport->value, Worlds::default());
        abort_unless($this->canRestore($account), 403, 'Contas da equipe não podem ser alteradas por aqui.');
    }

    private function character(Account $account, int $player): object
    {
        return DB::connection('canary')->table('players')->where('id', $player)->where('account_id', $account->id)
            ->first(['id', 'name', 'account_id', 'deletion', 'level', 'vocation', 'lastlogout']) ?? abort(404);
    }

    private function back(Account $account, int $player, string $message): RedirectResponse
    {
        return redirect()->route('admin.players.items', [$account->id, $player])->with('status', $message);
    }
}
