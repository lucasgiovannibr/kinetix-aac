<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAccountRequirementRequest;
use App\Models\AccountRequirement;
use App\Models\Canary\Account;
use App\Support\AccountRequirements;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Pendências na conta pelo lado da equipe: lista, criar (pela ficha da conta) e cancelar. Ver exige players.view;
 * criar e cancelar exigem a permissão de banir, no mundo principal.
 */
class AccountRequirementController extends Controller
{
    public const FILTERS = ['pending' => 'Pendentes', 'overdue' => 'Vencidas', 'done' => 'Resolvidas', 'cancelled' => 'Canceladas'];

    public function index(Request $request): View
    {
        Gate::authorize(StaffPermission::PlayersView->value, Worlds::default());
        $filter = array_key_exists($f = (string) $request->query('filter'), self::FILTERS) ? $f : 'pending';

        return view('admin.requirements.index', [
            'requirements' => AccountRequirement::with(['account', 'creator'])
                ->when($filter === 'pending', fn ($q) => $q->pending()->orderBy('due_at'))
                ->when($filter === 'overdue', fn ($q) => $q->overdue()->orderBy('due_at'))
                ->when(in_array($filter, ['done', 'cancelled'], true), fn ($q) => $q->where('status', $filter)->latest('resolved_at'))
                ->paginate(25)->withQueryString(),
            'filter' => $filter,
            'filters' => self::FILTERS,
            'counts' => ['pending' => AccountRequirement::pending()->count(), 'overdue' => AccountRequirement::overdue()->count()],
        ]);
    }

    public function store(StoreAccountRequirementRequest $request, Account $account): RedirectResponse
    {
        Gate::authorize(StaffPermission::PlayersBan->value, Worlds::default());

        $requirement = AccountRequirements::create($account, $request->validated(), $request->user());

        return redirect()->route('admin.players.show', ['account' => $account->id, 'tab' => 'requirements'])
            ->with('status', "Pendência criada: {$requirement->typeLabel()}. O jogador foi avisado por e-mail e na conta.");
    }

    public function cancel(Request $request, AccountRequirement $requirement): RedirectResponse
    {
        Gate::authorize(StaffPermission::PlayersBan->value, Worlds::default());

        if (! $requirement->isPending()) {
            return back()->with('status', 'Esta pendência já foi encerrada.');
        }
        AccountRequirements::cancel($requirement, $request->user());

        return back()->with('status', 'Pendência cancelada.');
    }
}
