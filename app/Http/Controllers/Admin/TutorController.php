<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Canary\Account;
use App\Models\StaffAuditLog;
use App\Models\TutorApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Candidaturas a tutor: a equipe aprova ou recusa com uma mensagem que o jogador vê na página dele. */
class TutorController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists($s = (string) $request->query('status', 'pending'), TutorApplication::STATUSES) ? $s : 'pending';

        $applications = TutorApplication::with('decider:id,name')->where('status', $status)
            ->orderBy($status === 'pending' ? 'created_at' : 'decided_at', $status === 'pending' ? 'asc' : 'desc')
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('admin.tutors.index', [
            'applications' => $applications,
            'accounts' => Account::whereIn('id', $applications->pluck('account_id'))->get(['id', 'name', 'creation'])->keyBy('id'),
            'status' => $status,
            'statuses' => TutorApplication::STATUSES,
            'counts' => TutorApplication::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function decide(Request $request, TutorApplication $application): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'note' => ['nullable', 'required_if:decision,rejected', 'string', 'max:255'],
        ], ['note.required_if' => 'Escreva o motivo da recusa: o jogador vê essa mensagem.'], ['note' => 'mensagem']);

        $application->update(['status' => $data['decision'], 'note' => $data['note'] ?? null, 'decided_by' => $request->user()->id, 'decided_at' => now()]);
        StaffAuditLog::record($data['decision'] === 'approved' ? 'tutor.approve' : 'tutor.reject',
            ['type' => 'account', 'id' => $application->account_id, 'label' => $application->character_name], $data['note'] ?? null);

        return back()->with('status', "Candidatura de {$application->character_name} ".($data['decision'] === 'approved' ? 'aprovada' : 'recusada').'.');
    }
}
