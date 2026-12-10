<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FreezeAccountRequest;
use App\Models\AccountFreeze;
use App\Models\Canary\Account;
use App\Support\AccountFreezes;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Contas congeladas para análise: lista, congelar (pela ficha da conta) e liberar. Mesma permissão de banir,
 * no mundo principal (até o Canary ter `world_id` nos personagens).
 */
class AccountFreezeController extends Controller
{
    public const FILTERS = ['active' => 'Em análise', 'due' => 'Revisão vencida', 'lifted' => 'Liberadas'];

    public function index(Request $request): View
    {
        $this->authorizeBan();
        $filter = array_key_exists($f = (string) $request->query('filter'), self::FILTERS) ? $f : 'active';

        $freezes = AccountFreeze::with(['account', 'frozenBy', 'liftedBy'])
            ->when($filter === 'active', fn ($q) => $q->active()->orderBy('review_at'))
            ->when($filter === 'due', fn ($q) => $q->dueForReview()->orderBy('review_at'))
            ->when($filter === 'lifted', fn ($q) => $q->whereNotNull('lifted_at')->latest('lifted_at'))
            ->paginate(25)->withQueryString();

        return view('admin.freezes.index', [
            'freezes' => $freezes,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'counts' => [
                'active' => AccountFreeze::active()->count(),
                'due' => AccountFreeze::dueForReview()->count(),
            ],
        ]);
    }

    public function store(FreezeAccountRequest $request, Account $account): RedirectResponse
    {
        $this->authorizeBan();

        if (AccountFreeze::activeFor($account->id)) {
            return back()->with('status', 'Esta conta já está congelada.');
        }
        if ($account->id === $request->user()->id) {
            return back()->with('status', 'Você não pode congelar a sua própria conta.');
        }

        $freeze = AccountFreezes::freeze($account, $request->validated(), $request->user());

        return redirect()->route('admin.players.show', $account->id)
            ->with('status', "Conta congelada ({$freeze->levelLabel()}). O jogador foi avisado no ticket #{$freeze->ticket_id}.");
    }

    public function lift(Request $request, AccountFreeze $freeze): RedirectResponse
    {
        $this->authorizeBan();
        $data = $request->validate(['lift_reason' => ['required', 'string', 'min:3', 'max:255']]);

        if (! $freeze->isActive()) {
            return back()->with('status', 'Esta conta já foi liberada.');
        }

        AccountFreezes::lift($freeze, $data['lift_reason'], $request->user());

        return back()->with('status', 'Conta liberada. O jogador foi avisado no ticket.');
    }

    private function authorizeBan(): void
    {
        Gate::authorize(StaffPermission::PlayersBan->value, Worlds::default());
    }
}
