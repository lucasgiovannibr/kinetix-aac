<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClientCrashReport;
use App\Models\StaffAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Erros do client: o que os jogadores enviaram depois de um fechamento inesperado. */
class CrashReportController extends Controller
{
    public function index(Request $request): View
    {
        $full = $request->boolean('full');

        return view('admin.crash-reports.index', [
            'reports' => ClientCrashReport::query()->when($full, fn ($q) => $q->where('full', true))
                ->latest('id')->paginate(30)->withQueryString(),
            'full' => $full,
            'common' => ClientCrashReport::whereNotNull('exception')->where('created_at', '>=', now()->subDays(30))
                ->selectRaw('exception, count(*) as total')->groupBy('exception')->orderByDesc('total')->limit(5)->get(),
            'days' => (int) config('ot.crash_reports.days'),
        ]);
    }

    public function show(ClientCrashReport $report): View
    {
        return view('admin.crash-reports.show', ['report' => $report]);
    }

    public function destroy(ClientCrashReport $report): RedirectResponse
    {
        StaffAuditLog::record('crash.delete', ['type' => 'crash_report', 'id' => $report->id, 'label' => $report->exception ?? 'Relatório #'.$report->id]);
        $report->delete();

        return redirect()->route('admin.crash-reports')->with('status', 'Relatório excluído.');
    }
}
