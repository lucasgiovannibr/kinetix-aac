<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Enums\StaffRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveStaffMemberRequest;
use App\Http\Requests\Admin\SaveStaffPermissionsRequest;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\StaffMember;
use App\Support\Worlds;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Quem faz parte da equipe do painel. Ninguém muda o próprio cargo nem se retira: assim sempre sobra ao menos
 * um administrador (só administradores chegam aqui) e ninguém se tranca para fora por engano.
 */
class StaffController extends Controller
{
    /** Sem nenhuma ação no painel por tantos dias, o membro aparece como inativo. */
    private const INACTIVE_DAYS = 30;

    public function index(Request $request): View
    {
        $members = StaffMember::orderByRaw($this->roleOrder())->oldest()->get();
        $ids = $members->pluck('account_id');
        $accounts = Account::whereIn('id', $ids->merge($members->pluck('added_by'))->filter()->unique())
            ->pluck('name', 'id');

        // Atividade de cada membro: última ação registrada e quantas nos últimos 30 dias.
        $lastAction = StaffAuditLog::whereIn('account_id', $ids)->groupBy('account_id')->selectRaw('account_id, max(created_at) as last_at')->pluck('last_at', 'account_id');
        $recentCount = StaffAuditLog::whereIn('account_id', $ids)->where('created_at', '>=', now()->subDays(30))
            ->groupBy('account_id')->selectRaw('account_id, count(*) as total')->pluck('total', 'account_id');
        $twoFactor = DB::table('account_two_factor')->whereIn('account_id', $ids)->pluck('method', 'account_id');

        $activity = $members->mapWithKeys(function (StaffMember $m) use ($lastAction, $recentCount, $twoFactor) {
            $last = isset($lastAction[$m->account_id]) ? Carbon::parse($lastAction[$m->account_id]) : null;

            return [$m->account_id => [
                'last' => $last,
                'actions30' => (int) ($recentCount[$m->account_id] ?? 0),
                'twoFactor' => $twoFactor[$m->account_id] ?? null,
                'inactive' => ($last ?? $m->created_at)?->lt(now()->subDays(self::INACTIVE_DAYS)) ?? false,
            ]];
        });

        return view('admin.staff.index', [
            'members' => $members,
            'accounts' => $accounts,
            'activity' => $activity,
            'selfId' => $request->user()->id,
            'roles' => $this->roleOptions(),
            'worlds' => Worlds::all(),
            'multiWorld' => Worlds::isMultiWorld(),
            'requireTwoFactor' => (bool) config('ot.admin.require_two_factor'),
            'inactiveDays' => self::INACTIVE_DAYS,
            'stats' => [
                'members' => $members->count(),
                'admins' => $members->where('role', StaffRole::Admin)->count(),
                'byRole' => $members->countBy(fn (StaffMember $m) => $m->role->label())->all(),
                'withoutTwoFactor' => $activity->whereNull('twoFactor')->count(),
                'inactive' => $activity->where('inactive', true)->count(),
                'actions30' => $activity->sum('actions30'),
            ],
            'changes' => StaffAuditLog::with('actor:id,name')->where('action', 'like', 'staff.%')->latest('created_at')->latest('id')->limit(8)->get(),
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
            'addedBy' => $member->added_by ? Account::whereKey($member->added_by)->value('name') : null,
            'twoFactor' => DB::table('account_two_factor')->where('account_id', $member->account_id)->value('method'),
            'recent' => StaffAuditLog::with('actor:id,name')->where('account_id', $member->account_id)->latest('created_at')->latest('id')->limit(10)->get(),
            'actions30' => StaffAuditLog::where('account_id', $member->account_id)->where('created_at', '>=', now()->subDays(30))->count(),
            'history' => StaffAuditLog::with('actor:id,name')->where('action', 'like', 'staff.%')->where('target_type', 'account')
                ->where('target_id', $member->account_id)->latest('created_at')->latest('id')->limit(10)->get(),
            'isAdmin' => $member->role === StaffRole::Admin,
            'permissions' => collect(StaffPermission::adjustable())->map(fn (StaffPermission $p) => [
                'value' => $p->value,
                'label' => $p->label(),
                'granted' => $member->grants($p),
                'byRole' => $member->role->grants($p),
                'requires' => $p->requires()?->label(),
            ]),
            'roles' => $this->roleOptions(),
            'worlds' => Worlds::all(),
            'multiWorld' => Worlds::isMultiWorld(),
        ]);
    }

    public function update(SaveStaffMemberRequest $request, StaffMember $member): RedirectResponse
    {
        abort_if($member->account_id === $request->user()->id, 403, 'Você não pode mudar o seu próprio cargo.');

        $before = ['role' => $member->role->value, 'worlds' => $member->worlds];
        $exceptions = $member->permissions ? $member->exceptions() : [];
        $member->update(['role' => $request->role(), 'worlds' => $request->worlds()]);
        $after = ['role' => $member->role->value, 'worlds' => $member->worlds];

        $name = Account::whereKey($member->account_id)->value('name') ?? "#{$member->account_id}";
        if ($before !== $after) {
            // Trocar o cargo apaga as permissões ajustadas: o log mostra quais eram.
            if ($exceptions && ! $member->permissions) {
                $before += $exceptions;
                $after += $member->exceptions();
            }
            StaffAuditLog::record('staff.update', $this->target($member->account_id, $name), $request->input('reason'),
                ['from' => $before, 'to' => $after]);
        }

        return redirect()->route('admin.staff')->with('status', "Cargo de {$name} salvo.");
    }

    /** Libera ou tira permissões só desta pessoa, sem mudar o cargo. */
    public function updatePermissions(SaveStaffPermissionsRequest $request, StaffMember $member): RedirectResponse
    {
        $before = $member->exceptions();
        $member->setPermissions($request->permissions());
        $after = $member->exceptions();

        $name = Account::whereKey($member->account_id)->value('name') ?? "#{$member->account_id}";
        if ($before !== $after) {
            StaffAuditLog::record('staff.permissions', $this->target($member->account_id, $name), $request->validated('reason'), ['from' => $before, 'to' => $after]);
        }

        return redirect()->route('admin.staff.edit', $member)->with('status', "Permissões de {$name} salvas. Já estão valendo.");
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
