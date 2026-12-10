<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaffAuditLog;
use App\Support\BusinessReport;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Relatórios do negócio (rota com payments.view): vendas, pagantes, produtos e público num período, e o CSV. */
class BusinessReportController extends Controller
{
    public function index(Request $request): View
    {
        $report = new BusinessReport(BusinessReport::days($request->query('days')));
        $series = $report->series();

        return view('admin.reports.business', [
            'days' => $report->days,
            'periods' => collect(BusinessReport::PERIODS)->map(fn (string $label, int $days) => ['label' => $label, 'href' => route('admin.business', ['days' => $days])])->all(),
            'start' => $report->start(),
            'totals' => $report->totals(),
            'payers' => $report->payers(),
            'conversion' => $report->conversion(),
            'series' => $series,
            'products' => $report->products(),
            'topBuyers' => $report->topBuyers(),
            'exceptions' => $report->exceptions(),
            'subscriptions' => $report->subscriptions(),
            'audience' => $report->audience(),
            'revenueBars' => array_map(fn (array $row) => ['label' => $row['label'], 'value' => $row['revenue']], $series),
            'accountBars' => array_map(fn (array $row) => ['label' => $row['label'], 'value' => $row['accounts']], $series),
        ]);
    }

    /** Uma linha por dia (ou por mês, em 12 meses), para planilha. */
    public function export(Request $request): StreamedResponse
    {
        $report = new BusinessReport(BusinessReport::days($request->query('days')));
        StaffAuditLog::record('business.export', [], null, ['days' => $report->days]);
        $currency = strtoupper((string) config('ot.shop.currency'));

        return response()->streamDownload(function () use ($report, $currency) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Período', "Receita ({$currency})", 'Pedidos pagos', 'Pagantes', 'Contas novas'], ';');
            foreach ($report->series() as $row) {
                fputcsv($out, [$row['label'], number_format($row['revenue'] / 100, 2, ',', ''), $row['orders'], $row['payers'], $row['accounts']], ';');
            }
            fclose($out);
        }, "relatorio-{$report->days}-dias-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
