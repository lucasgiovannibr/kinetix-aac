<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffAuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Log de auditoria da equipe, do mais novo para o mais antigo, com filtro por ação e por alvo. */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $actions = StaffAuditLog::query()->distinct()->orderBy('action')->pluck('action')
            ->mapWithKeys(fn (string $a) => [$a => StaffAuditLog::ACTIONS[$a] ?? $a])->all();
        $action = array_key_exists($a = (string) $request->query('action'), $actions) ? $a : '';
        $search = trim((string) $request->query('search'));

        $logs = StaffAuditLog::with('actor')
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($search !== '', fn ($q) => $q->where('target_label', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit', compact('logs', 'actions', 'action', 'search'));
    }
}
