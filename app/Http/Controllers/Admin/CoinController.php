<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdjustCoinsRequest;
use App\Support\CoinLedger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Extrato de coins de todas as contas e ajuste manual. */
class CoinController extends Controller
{
    public function index(Request $request): View
    {
        $direction = array_key_exists($d = (string) $request->query('direction'), CoinLedger::DIRECTIONS) ? $d : '';
        $source = array_key_exists($s = (string) $request->query('source'), CoinLedger::SOURCES) ? $s : '';
        $coinType = array_key_exists($c = (int) $request->query('coin_type'), CoinLedger::COIN_TYPES) ? $c : null;
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);

        $accounts = DB::connection('canary')->table('accounts');
        $monthIn = CoinLedger::totalsSince(now()->startOfMonth());

        return view('admin.coins.index', [
            'ledger' => CoinLedger::paginate(['direction' => $direction, 'source' => $source, 'coin_type' => $coinType, 'search' => $search]),
            'direction' => $direction, 'source' => $source, 'coinType' => $coinType, 'search' => $search,
            'sources' => collect(CoinLedger::SOURCES)->map(fn ($s) => $s[0])->all(),
            'totals' => [
                'transferable' => (int) (clone $accounts)->sum('coins_transferable'),
                'coins' => (int) (clone $accounts)->sum('coins'),
                'reserved' => (int) (clone $accounts)->sum('coins_reserved'),
                'month_in' => (int) $monthIn->coins_in,
                'month_out' => (int) $monthIn->coins_out,
            ],
            'richest' => (clone $accounts)->selectRaw('id, name, coins + coins_transferable as total')->orderByDesc('total')->limit(5)->get(),
            'canAdjust' => $request->user()->can(StaffPermission::CoinsManage->value),
        ]);
    }

    public function adjust(AdjustCoinsRequest $request): RedirectResponse
    {
        $account = $request->target();
        $amount = $request->signedAmount();
        CoinLedger::adjust($account, $amount, $request->input('column'), $request->input('reason'));

        $what = number_format(abs($amount), 0, ',', '.').' coins';

        return back()->with('status', $amount > 0 ? "{$what} dadas para {$account->name}." : "{$what} tiradas de {$account->name}.");
    }
}
