<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustCoinsRequest;
use App\Models\CoinApproval;
use App\Models\StaffAuditLog;
use App\Support\AccountLookup;
use App\Support\CoinLedger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Extrato de coins de todas as contas e ajuste manual. */
class CoinController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $accounts = DB::connection('canary')->table('accounts');
        $monthStart = now()->startOfMonth();
        $month = CoinLedger::totalsSince($monthStart);
        $staffMonth = DB::connection('canary')->table('coins_transactions')->where('timestamp', '>=', $monthStart)
            ->where('description', 'like', CoinLedger::SOURCES['staff'][1])
            ->selectRaw('coalesce(sum(case when type = 1 then amount end), 0) as given, coalesce(sum(case when type = 2 then amount end), 0) as taken, count(*) as total')
            ->first();

        return view('admin.coins.index', [
            'ledger' => CoinLedger::paginate($filters),
            ...$filters,
            'sources' => collect(CoinLedger::SOURCES)->map(fn ($s) => $s[0])->put('other', 'Outros (jogo, servidor)')->all(),
            'totals' => [
                'transferable' => (int) (clone $accounts)->sum('coins_transferable'),
                'coins' => (int) (clone $accounts)->sum('coins'),
                'reserved' => (int) (clone $accounts)->sum('coins_reserved'),
                'holders' => (clone $accounts)->where(fn ($q) => $q->where('coins', '>', 0)->orWhere('coins_transferable', '>', 0))->count(),
                'month_in' => (int) $month->coins_in,
                'month_out' => (int) $month->coins_out,
                'staff_given' => (int) $staffMonth->given,
                'staff_taken' => (int) $staffMonth->taken,
                'staff_count' => (int) $staffMonth->total,
            ],
            'flow' => CoinLedger::flowBySource($monthStart),
            'daily' => CoinLedger::dailyFlow(),
            'richest' => (clone $accounts)->selectRaw('id, name, coins, coins_transferable, coins + coins_transferable as total')->orderByDesc('total')->limit(8)->get(),
            'adjustments' => StaffAuditLog::with('actor')->where('action', 'coins.adjust')->latest('id')->limit(6)->get(),
            'canAdjust' => $request->user()->can(StaffPermission::CoinsManage->value),
            'pendingApprovals' => CoinApproval::pending()->count(),
            'approvalThreshold' => CoinApproval::threshold(),
        ]);
    }

    /** Planilha (CSV) do extrato com os mesmos filtros da página. */
    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        StaffAuditLog::record('coins.export', [], null, array_filter($request->only(['direction', 'source', 'coin_type', 'search', 'from', 'to', 'large'])));

        return response()->streamDownload(function () use ($filters) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Data', 'Conta', 'Descrição', 'Tipo de coin', 'Entrada', 'Saída'], ';');
            CoinLedger::query($filters)->chunk(1000, function ($rows) use ($out) {
                foreach ($rows as $row) {
                    fputcsv($out, [
                        $row->timestamp ? Carbon::parse($row->timestamp)->format('d/m/Y H:i') : '', $row->account_name ?? '#'.$row->account_id, $row->description,
                        CoinLedger::COIN_TYPES[$row->coin_type] ?? $row->coin_type, $row->type == 1 ? $row->amount : '', $row->type == 1 ? '' : $row->amount,
                    ], ';');
                }
            });
            fclose($out);
        }, 'extrato-coins-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Saldo de uma conta para o formulário de ajuste (confere a conta antes de aplicar). */
    public function lookup(Request $request): JsonResponse
    {
        $account = AccountLookup::find(mb_substr((string) $request->query('account'), 0, 255));

        return $account
            ? response()->json(['found' => true, 'name' => $account->name, 'coins_transferable' => (int) $account->coins_transferable, 'coins' => (int) $account->coins])
            : response()->json(['found' => false]);
    }

    /**
     * @return array{direction: string, source: string, coin_type: ?int, search: string, from: ?string, to: ?string, large: bool}
     */
    private function filters(Request $request): array
    {
        $date = fn (string $key) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d = (string) $request->query($key)) ? $d : null;
        $sources = [...array_keys(CoinLedger::SOURCES), 'other'];

        return [
            'direction' => array_key_exists($d = (string) $request->query('direction'), CoinLedger::DIRECTIONS) ? $d : '',
            'source' => in_array($s = (string) $request->query('source'), $sources, true) ? $s : '',
            'coin_type' => array_key_exists($c = (int) $request->query('coin_type'), CoinLedger::COIN_TYPES) ? $c : null,
            'search' => mb_substr(trim((string) $request->query('search')), 0, 60),
            'from' => $date('from'),
            'to' => $date('to'),
            'large' => $request->boolean('large'),
        ];
    }

    public function adjust(AdjustCoinsRequest $request): RedirectResponse
    {
        $account = $request->target();
        $amount = $request->signedAmount();
        $what = number_format(abs($amount), 0, ',', '.').' coins';

        if (CoinApproval::needsApproval($amount)) {
            $approval = CoinApproval::create([
                'account_id' => $account->id, 'account_name' => $account->name, 'amount' => $amount,
                'column' => $request->input('column'), 'reason' => $request->input('reason'), 'requested_by' => $request->user()->id,
            ]);
            StaffAuditLog::record('coins.request', ['type' => 'account', 'id' => $account->id, 'label' => $account->name], $approval->reason, [
                'approval' => $approval->id, 'amount' => $amount, 'coin_type' => $approval->coinTypeLabel(),
            ]);

            return back()->with('status', "Pedido de {$what} para {$account->name} enviado. Ajustes a partir de "
                .number_format(CoinApproval::threshold(), 0, ',', '.').' coins só valem depois que outra pessoa da equipe aprova, em Aprovações de coins.');
        }

        CoinLedger::adjust($account, $amount, $request->input('column'), $request->input('reason'));

        return back()->with('status', $amount > 0 ? "{$what} dadas para {$account->name}." : "{$what} tiradas de {$account->name}.");
    }
}
