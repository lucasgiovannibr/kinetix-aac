<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\TwitchPartnerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Inscrições de streamers no programa de parceiros da Twitch (o mesmo que o comando ot:twitch-partner). */
class PartnerController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists($s = (string) $request->query('status', 'pending'), TwitchPartnerApplication::STATUSES) ? $s : 'pending';

        $applications = TwitchPartnerApplication::where('status', $status)
            ->orderBy('created_at', $status === 'pending' ? 'asc' : 'desc')
            ->paginate(30)
            ->withQueryString();

        return view('admin.partners.index', [
            'applications' => $applications,
            'accounts' => Account::whereIn('id', $applications->pluck('account_id'))->pluck('name', 'id'),
            'status' => $status,
            'statuses' => TwitchPartnerApplication::STATUSES,
            'counts' => TwitchPartnerApplication::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function decide(Request $request, TwitchPartnerApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $application->update(['status' => $data['decision'], 'note' => $data['note'] ?? null]);
        StaffAuditLog::record($data['decision'] === 'approved' ? 'partner.approve' : 'partner.reject',
            ['type' => 'account', 'id' => $application->account_id, 'label' => $application->channel], $data['note'] ?? null);

        return back()->with('status', $data['decision'] === 'approved' ? "Canal {$application->channel} aprovado." : "Canal {$application->channel} recusado.");
    }
}
