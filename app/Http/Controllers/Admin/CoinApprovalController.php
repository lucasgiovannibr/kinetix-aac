<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\CoinApproval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Aprovações de coins: ajustes grandes esperando uma segunda pessoa da equipe.
 * Ver exige payments.view (rota); aprovar e recusar, coins.manage e não ser quem pediu; cancelar, ser quem pediu.
 */
class CoinApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $pending = CoinApproval::with('requester')->pending()->oldest('id')->get();

        return view('admin.coins.approvals', [
            'pending' => $pending,
            'history' => CoinApproval::with(['requester', 'decider'])->where('status', '!=', 'pending')->latest('decided_at')->paginate(20),
            'threshold' => CoinApproval::threshold(),
            'canDecide' => $request->user()->can(StaffPermission::CoinsManage->value),
            'approverCounts' => $pending->mapWithKeys(fn (CoinApproval $a) => [$a->id => $a->approvers()->count()]),
        ]);
    }

    public function approve(Request $request, CoinApproval $approval): RedirectResponse
    {
        $this->ensureCanDecide($request, $approval);

        if (! $approval->approve($request->user())) {
            return back()->withErrors(['approval' => 'Este pedido já foi decidido por outra pessoa.']);
        }

        $what = number_format(abs($approval->amount), 0, ',', '.').' coins';

        return back()->with('status', ($approval->amount > 0 ? "{$what} dadas para" : "{$what} tiradas de")." {$approval->account_name}. Pedido aprovado.");
    }

    public function reject(Request $request, CoinApproval $approval): RedirectResponse
    {
        $this->ensureCanDecide($request, $approval);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:200']])['note'] ?? null;

        return $approval->close($request->user(), 'rejected', $note)
            ? back()->with('status', "Pedido de coins para {$approval->account_name} recusado. Nada mudou na conta.")
            : back()->withErrors(['approval' => 'Este pedido já foi decidido por outra pessoa.']);
    }

    public function cancel(Request $request, CoinApproval $approval): RedirectResponse
    {
        abort_unless($approval->requested_by === $request->user()->id, 403);

        return $approval->close($request->user(), 'cancelled')
            ? back()->with('status', 'Pedido cancelado. Nada mudou na conta.')
            : back()->withErrors(['approval' => 'Este pedido já foi decidido.']);
    }

    private function ensureCanDecide(Request $request, CoinApproval $approval): void
    {
        abort_unless($request->user()->can(StaffPermission::CoinsManage->value), 403);
        abort_if($approval->requested_by === $request->user()->id, 403, 'Quem pediu o ajuste não pode aprovar nem recusar o próprio pedido.');
    }
}
