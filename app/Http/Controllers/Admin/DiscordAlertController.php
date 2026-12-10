<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiscordAlert;
use App\Models\StaffAuditLog;
use App\Support\DiscordAlerts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Alertas da equipe no Discord: se estão ligados, o que já foi avisado e uma mensagem de teste. */
class DiscordAlertController extends Controller
{
    public function index(): View
    {
        return view('admin.alerts.index', [
            'enabled' => DiscordAlerts::enabled(),
            'hasRole' => filled(config('ot.alerts.discord_role')),
            'alerts' => DiscordAlert::latest('sent_at')->latest('id')->paginate(30),
            'openOutages' => DiscordAlert::where('kind', 'world_down')->whereNull('resolved_at')->count(),
        ]);
    }

    public function test(Request $request): RedirectResponse
    {
        if (! DiscordAlerts::enabled()) {
            return back()->withErrors(['alerts' => 'Configure OT_ALERTS_DISCORD_WEBHOOK no .env do servidor antes de testar.']);
        }
        if (! DiscordAlerts::test($request->user()->name)) {
            return back()->withErrors(['alerts' => 'O Discord recusou a mensagem. Confira a URL do webhook (detalhes no log do site).']);
        }
        StaffAuditLog::record('alerts.test', ['type' => 'system', 'id' => 0, 'label' => 'Alertas no Discord']);

        return back()->with('status', 'Mensagem de teste enviada. Confira o canal no Discord.');
    }
}
