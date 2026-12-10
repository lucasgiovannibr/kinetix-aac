<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/** Log de auditoria da equipe, do mais novo para o mais antigo, com filtro por ação, alvo, membro e período. */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $actions = StaffAuditLog::query()->distinct()->orderBy('action')->pluck('action')
            ->mapWithKeys(fn (string $a) => [$a => StaffAuditLog::ACTIONS[$a] ?? $a])->all();
        $action = array_key_exists($a = (string) $request->query('action'), $actions) ? $a : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);

        // Quem já fez alguma ação; "console" = comandos rodados no terminal (sem conta).
        $actors = ['console' => 'Terminal'] + Account::whereIn('id', StaffAuditLog::query()->whereNotNull('account_id')->distinct()->pluck('account_id'))
            ->orderBy('name')->pluck('name', 'id')->all();
        $actor = array_key_exists($m = (string) $request->query('actor'), $actors) ? $m : '';

        $from = $this->date($request->query('from'));
        $to = $this->date($request->query('to'));

        $logs = StaffAuditLog::with('actor')
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($search !== '', fn ($q) => $q->where('target_label', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->when($actor === 'console', fn ($q) => $q->whereNull('account_id'))
            ->when($actor !== '' && $actor !== 'console', fn ($q) => $q->where('account_id', (int) $actor))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->startOfDay()->utc()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->endOfDay()->utc()))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit', [
            'logs' => $logs, 'actions' => $actions, 'action' => $action, 'search' => $search,
            'actors' => $actors, 'actor' => $actor,
            'from' => $from?->format('Y-m-d'), 'to' => $to?->format('Y-m-d'),
        ]);
    }

    /** Data do filtro (Y-m-d, no fuso do site); valor inválido é ignorado. */
    private function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        return rescue(fn () => Carbon::createFromFormat('Y-m-d', $value, config('app.timezone')), null, false);
    }
}
