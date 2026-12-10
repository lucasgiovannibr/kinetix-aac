<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffPermission;
use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Support\Punishments;
use App\Support\ReportQueue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Fila de denúncias agrupadas pelo personagem denunciado. Quem responde tickets atende; punir exige players.ban. */
class ReportQueueController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(StaffPermission::TicketsReply->value);
        $violation = array_key_exists($v = (string) $request->query('violation'), Ticket::VIOLATIONS) ? $v : null;
        $groups = ReportQueue::groups($violation);
        $page = LengthAwarePaginator::resolveCurrentPage();

        return view('admin.reports.index', [
            'groups' => (new LengthAwarePaginator($groups->forPage($page, 25)->values(), $groups->count(), 25, $page))
                ->withPath(route('admin.reports'))->withQueryString(),
            'violation' => $violation,
            'violations' => Ticket::VIOLATIONS,
            'hot' => (int) config('ot.tickets.report_hot'),
        ]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        Gate::authorize(StaffPermission::TicketsReply->value);
        $name = trim((string) $request->query('name'));
        $case = $name !== '' ? ReportQueue::case($name) : null;
        if (! $case || $case['tickets']->isEmpty()) {
            return redirect()->route('admin.reports')->with('status', 'Não há denúncias em aberto para este personagem.');
        }

        return view('admin.reports.show', $case + [
            'name' => $case['tickets']->last()->reported_name,
            'outcomes' => ReportQueue::OUTCOMES,
            'violations' => Ticket::VIOLATIONS,
            'banReason' => Punishments::reasonForViolation(
                $case['tickets']->countBy(fn (Ticket $t) => data_get($t->details, 'violation'))->sortDesc()->keys()->first()
            ),
        ]);
    }

    public function resolve(Request $request): RedirectResponse
    {
        Gate::authorize(StaffPermission::TicketsReply->value);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30'],
            'outcome' => ['required', Rule::in(array_keys(ReportQueue::OUTCOMES))],
            'message' => ['nullable', 'string', 'min:10', 'max:2000'],
        ]);

        $count = ReportQueue::resolve($data['name'], $data['outcome'], $data['message'] ?? null, $request->user());

        return redirect()->route('admin.reports')->with('status', $count
            ? "Caso de {$data['name']} encerrado: {$count} denúncia(s) respondida(s) e fechada(s)."
            : 'Não havia denúncias em aberto para este personagem.');
    }
}
