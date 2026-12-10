<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountFreeze;
use App\Models\FraudAlert;
use App\Models\StaffAuditLog;
use App\Support\FraudDetector;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Alertas do antifraude: lista, verificar agora e encerrar (resolvido ou falso positivo). A rota exige payments.view. */
class FraudAlertController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists($s = (string) $request->query('status'), FraudAlert::STATUSES) ? $s : 'open';
        $rule = array_key_exists($r = (string) $request->query('rule'), FraudAlert::RULES) ? $r : null;

        $alerts = FraudAlert::with(['account', 'handler'])->where('status', $status)
            ->when($rule, fn ($q) => $q->where('rule', $rule))
            ->orderByRaw("CASE severity WHEN 'danger' THEN 0 WHEN 'warning' THEN 1 ELSE 2 END")->latest('id')
            ->paginate(25)->withQueryString();

        return view('admin.fraud.index', [
            'alerts' => $alerts,
            'status' => $status,
            'rule' => $rule,
            'statuses' => FraudAlert::STATUSES,
            'rules' => FraudAlert::RULES,
            'counts' => FraudAlert::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->all(),
            'frozen' => AccountFreeze::active()->whereIn('account_id', $alerts->pluck('account_id')->filter()->unique())->pluck('account_id')->all(),
        ]);
    }

    public function scan(): RedirectResponse
    {
        $found = array_sum(FraudDetector::run());

        return redirect()->route('admin.fraud')->with('status', $found ? "Verificação feita: {$found} alerta(s) novo(s)." : 'Verificação feita: nenhum alerta novo.');
    }

    public function close(Request $request, FraudAlert $alert): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['resolved', 'dismissed'])],
            'note' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        if ($alert->status !== 'open') {
            return back()->with('status', 'Este alerta já foi encerrado.');
        }

        $alert->update(['status' => $data['status'], 'note' => $data['note'], 'handled_by' => $request->user()->id, 'handled_at' => now()]);
        StaffAuditLog::record('fraud.'.$data['status'], ['type' => 'account', 'id' => $alert->account_id, 'label' => $alert->account?->name],
            $data['note'], ['alert' => "#{$alert->id} {$alert->ruleLabel()}"]);

        return back()->with('status', $data['status'] === 'resolved' ? 'Alerta marcado como resolvido.' : 'Alerta marcado como falso positivo.');
    }
}
