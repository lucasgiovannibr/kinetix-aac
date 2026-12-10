<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveStaffMemberRequest;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Quem faz parte da equipe do painel. Ninguém muda o próprio cargo nem se retira: assim sempre sobra ao menos
 * um administrador (só administradores chegam aqui) e ninguém se tranca para fora por engano.
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $members = StaffMember::orderByRaw($this->roleOrder())->oldest()->get();
        $accounts = Account::whereIn('id', $members->pluck('account_id')->merge($members->pluck('added_by'))->filter()->unique())
            ->pluck('name', 'id');

        return view('admin.staff.index', [
            'members' => $members,
            'accounts' => $accounts,
            'selfId' => $request->user()->id,
            'roles' => $this->roleOptions(),
            'worlds' => Worlds::all(),
            'multiWorld' => Worlds::isMultiWorld(),
            // Tabela "o que cada cargo pode": uma linha por permissão, uma coluna por cargo.
            'matrix' => collect(StaffPermission::cases())->map(fn (StaffPermission $p) => [
                'label' => $p->label(),
                'worldScoped' => $p->isWorldScoped(),
                'grants' => collect(StaffRole::cases())->map(fn (StaffRole $role) => $role->grants($p))->all(),
            ]),
        ]);
    }

    public function store(SaveStaffMemberRequest $request): RedirectResponse
    {
        $account = $request->account();
        StaffMember::create([
            'account_id' => $account->id, 'role' => $request->role(), 'worlds' => $request->worlds(), 'added_by' => $request->user()->id,
        ]);
        StaffAuditLog::record('staff.grant', $this->target($account->id, $account->name), $request->input('reason'),
            ['role' => $request->role()->value, 'worlds' => $request->worlds()]);

        return redirect()->route('admin.staff')->with('status', "{$account->name} entrou na equipe como {$request->role()->label()}.");
    }

    public function edit(Request $request, StaffMember $member): View|RedirectResponse
    {
        if ($member->account_id === $request->user()->id) {
            return redirect()->route('admin.staff')->with('status', 'Você não pode mudar o seu próprio cargo. Peça a outro administrador.');
        }

        return view('admin.staff.edit', [
            'member' => $member,
            'accountName' => Account::whereKey($member->account_id)->value('name') ?? "#{$member->account_id}",
            'roles' => $this->roleOptions(),
            'worlds' => Worlds::all(),
            'multiWorld' => Worlds::isMultiWorld(),
        ]);
    }

    public function update(SaveStaffMemberRequest $request, StaffMember $member): RedirectResponse
    {
        abort_if($member->account_id === $request->user()->id, 403, 'Você não pode mudar o seu próprio cargo.');

        $before = ['role' => $member->role->value, 'worlds' => $member->worlds];
        $member->update(['role' => $request->role(), 'worlds' => $request->worlds()]);
        $after = ['role' => $member->role->value, 'worlds' => $member->worlds];

        $name = Account::whereKey($member->account_id)->value('name') ?? "#{$member->account_id}";
        if ($before !== $after) {
            StaffAuditLog::record('staff.update', $this->target($member->account_id, $name), $request->input('reason'),
                ['from' => $before, 'to' => $after]);
        }

        return redirect()->route('admin.staff')->with('status', "Cargo de {$name} salvo.");
    }

    public function destroy(Request $request, StaffMember $member): RedirectResponse
    {
        abort_if($member->account_id === $request->user()->id, 403, 'Você não pode se retirar da equipe.');
        $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $name = Account::whereKey($member->account_id)->value('name') ?? "#{$member->account_id}";
        $member->delete();
        StaffAuditLog::record('staff.revoke', $this->target($member->account_id, $name), $request->input('reason'),
            ['role' => $member->role->value, 'worlds' => $member->worlds]);

        return redirect()->route('admin.staff')->with('status', "{$name} saiu da equipe.");
    }

    /** @return array<string, string> */
    private function roleOptions(): array
    {
        return collect(StaffRole::cases())->mapWithKeys(fn (StaffRole $r) => [$r->value => $r->label()])->all();
    }

    /** Cargos na ordem do enum (administradores primeiro). */
    private function roleOrder(): string
    {
        $cases = collect(StaffRole::cases())->map(fn (StaffRole $r, int $i) => "when '{$r->value}' then {$i}")->implode(' ');

        return "case role {$cases} else 99 end";
    }

    /** @return array{type: string, id: int, label: string} */
    private function target(int $accountId, string $name): array
    {
        return ['type' => 'account', 'id' => $accountId, 'label' => $name];
    }
}
