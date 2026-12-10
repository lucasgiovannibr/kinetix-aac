<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AccountConnection;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\TwitchPartnerApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Inscrições de streamers no programa de parceiros da Twitch (o mesmo que o comando ot:twitch-partner). */
class PartnerController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists($s = (string) $request->query('status', 'pending'), TwitchPartnerApplication::STATUSES) ? $s : 'pending';
        $search = mb_substr(trim((string) $request->query('search')), 0, 50);

        $applications = TwitchPartnerApplication::with('decider:id,name')
            ->where('status', $status)
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('channel', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhereIn('account_id', Account::where('name', $search)->pluck('id'))))
            ->orderBy($status === 'pending' ? 'created_at' : 'decided_at', $status === 'pending' ? 'asc' : 'desc')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $ids = $applications->pluck('account_id');
        $counts = TwitchPartnerApplication::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $decided = ($counts['approved'] ?? 0) + ($counts['rejected'] ?? 0);
        $oldest = TwitchPartnerApplication::where('status', 'pending')->min('created_at');

        return view('admin.partners.index', [
            'applications' => $applications,
            'accounts' => Account::whereIn('id', $ids)->get(['id', 'name', 'creation', 'lastday'])->keyBy('id'),
            'mains' => DB::connection('canary')->table('players')->whereIn('account_id', $ids)->where('deletion', 0)
                ->orderByDesc('level')->get(['account_id', 'name', 'level', 'vocation'])->unique('account_id')->keyBy('account_id'),
            'linkedAt' => AccountConnection::where('provider', 'twitch')->whereIn('account_id', $ids)->pluck('created_at', 'account_id'),
            'rejections' => StaffAuditLog::where('action', 'partner.reject')->where('target_type', 'account')->whereIn('target_id', $ids)
                ->selectRaw('target_id, count(*) as total')->groupBy('target_id')->pluck('total', 'target_id'),
            'status' => $status,
            'search' => $search,
            'statuses' => TwitchPartnerApplication::STATUSES,
            'counts' => $counts,
            'notes' => TwitchPartnerApplication::NOTES,
            'stats' => [
                'pending' => (int) ($counts['pending'] ?? 0),
                'oldestDays' => $oldest ? (int) now()->diffInDays($oldest, true) : null,
                'partners' => (int) ($counts['approved'] ?? 0),
                'approved30' => TwitchPartnerApplication::where('status', 'approved')->where('decided_at', '>=', now()->subDays(30))->count(),
                'approvalRate' => $decided ? (int) round(($counts['approved'] ?? 0) / $decided * 100) : null,
            ],
            'open' => (bool) config('ot.twitch.partner_enrollment_open'),
        ]);
    }

    /** Aprova ou recusa. Também serve para rever uma decisão (encerrar uma parceria ou aprovar quem foi recusado). */
    public function decide(Request $request, TwitchPartnerApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:255'],
        ], ['note.required_if' => 'Escreva o motivo da recusa: o streamer vê essa mensagem na conta dele.'], ['note' => 'mensagem']);

        $wasApproved = $application->status === 'approved';
        $application->update([
            'status' => $data['decision'], 'note' => $data['note'] ?? null,
            'decided_by' => $request->user()->id, 'decided_at' => now(),
        ]);
        StaffAuditLog::record($data['decision'] === 'approved' ? 'partner.approve' : 'partner.reject',
            ['type' => 'account', 'id' => $application->account_id, 'label' => $application->channel], $data['note'] ?? null);

        $message = match (true) {
            $data['decision'] === 'approved' => "Canal {$application->channel} aprovado.",
            $wasApproved => "Parceria do canal {$application->channel} encerrada.",
            default => "Canal {$application->channel} recusado.",
        };

        return back()->with('status', $message);
    }
}
