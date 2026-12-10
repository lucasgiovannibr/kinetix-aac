<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FraudAlert;
use App\Support\Economy;
use Illuminate\View\View;

/** Saúde da economia do servidor (só leitura). A rota exige payments.view. */
class EconomyController extends Controller
{
    public function index(): View
    {
        $emission = Economy::emissionByMonth();

        return view('admin.economy.index', [
            'emission' => $emission,
            'thisMonth' => $emission[0],
            'store' => Economy::storeSpending(),
            'transfers' => Economy::transfers(),
            'gold' => Economy::gold(),
            'market' => Economy::market(),
            'openAlerts' => FraudAlert::open()->count(),
        ]);
    }
}
