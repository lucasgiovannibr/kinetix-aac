<?php

namespace App\Http\Controllers;

use App\Models\AccountRequirement;
use App\Support\AccountRequirements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Pendências da conta do lado do jogador: ver, confirmar advertência e trocar o nome pedido pela equipe. */
class AccountRequirementController extends Controller
{
    public function index(Request $request): View
    {
        $accountId = (int) $request->user()->id;
        AccountRequirements::syncTwoFactor($accountId);

        return view('account.requirements.index', [
            'pending' => AccountRequirement::pending()->where('account_id', $accountId)->orderBy('due_at')->get(),
            'history' => AccountRequirement::where('account_id', $accountId)->where('status', 'done')->latest('resolved_at')->limit(10)->get(),
        ]);
    }

    public function acknowledge(Request $request, AccountRequirement $requirement): RedirectResponse
    {
        $this->authorizeOwn($request, $requirement, 'acknowledge_warning');
        AccountRequirements::acknowledge($requirement);

        return redirect()->route('account.requirements')->with('status', 'Advertência confirmada. Obrigado!');
    }

    public function rename(Request $request, AccountRequirement $requirement): View
    {
        $this->authorizeOwn($request, $requirement, 'rename_character');

        return view('account.requirements.rename', ['requirement' => $requirement]);
    }

    public function updateName(Request $request, AccountRequirement $requirement): RedirectResponse
    {
        $this->authorizeOwn($request, $requirement, 'rename_character');
        $data = $request->validate(['name' => ['required', 'string', 'max:29']]);

        $name = trim($data['name']);
        if ($error = AccountRequirements::rename($requirement, $name)) {
            return back()->withInput()->withErrors(['name' => $error]);
        }

        return redirect()->route('account.requirements')->with('status', "Pronto! O personagem agora se chama {$name}.");
    }

    /** Só a dona da conta, só pendências em aberto do tipo certo (o resto é 404, para não revelar pendências de outros). */
    private function authorizeOwn(Request $request, AccountRequirement $requirement, string $type): void
    {
        abort_unless($requirement->account_id === (int) $request->user()->id && $requirement->type === $type && $requirement->isPending(), 404);
    }
}
