<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\SupportStats;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Desempenho do suporte (só leitura). A rota exige audit.view: mostra o trabalho de cada pessoa da equipe. */
class SupportPerformanceController extends Controller
{
    public function index(Request $request): View
    {
        $days = array_key_exists($d = (int) $request->query('days'), SupportStats::PERIODS) ? $d : 30;

        return view('admin.support.performance', [
            'days' => $days,
            'periods' => SupportStats::PERIODS,
            'stats' => SupportStats::summary($days),
            'deadlines' => Ticket::deadlineSummary(),
        ]);
    }
}
