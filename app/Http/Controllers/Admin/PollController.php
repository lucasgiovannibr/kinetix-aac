<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePollRequest;
use App\Models\Poll;
use App\Models\StaffAuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Enquetes da comunidade (/polls) pelo painel da equipe. */
class PollController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists($s = (string) $request->query('status'), Poll::STATUSES) ? $s : '';

        $polls = Poll::query()
            ->withCount('votes')
            ->when($status === 'scheduled', fn ($q) => $q->where('starts_at', '>', now()))
            ->when($status === 'open', fn ($q) => $q->active())
            ->when($status === 'closed', fn ($q) => $q->closed())
            ->latest('starts_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.polls.index', [
            'polls' => $polls, 'status' => $status, 'statuses' => Poll::STATUSES,
            'counts' => [
                '' => Poll::count(),
                'scheduled' => Poll::where('starts_at', '>', now())->count(),
                'open' => Poll::active()->count(),
                'closed' => Poll::closed()->count(),
            ],
        ]);
    }

    public function show(Poll $poll): View
    {
        $poll->load('options');

        return view('admin.polls.show', ['poll' => $poll, 'counts' => $poll->voteCounts()]);
    }

    public function create(): View
    {
        return view('admin.polls.form', ['poll' => new Poll(['min_level' => 0]), 'options' => '', 'optionsLocked' => false]);
    }

    public function store(SavePollRequest $request): RedirectResponse
    {
        $poll = DB::transaction(function () use ($request) {
            $poll = Poll::create($request->pollData());
            $this->saveOptions($poll, $request->optionList());

            return $poll;
        });
        $this->audit('poll.create', $poll, ['options' => $request->optionList()]);

        return redirect()->route('admin.polls.show', $poll)->with('status', 'Enquete criada.');
    }

    public function edit(Poll $poll): View
    {
        return view('admin.polls.form', [
            'poll' => $poll,
            'options' => $poll->options->pluck('text')->implode("\n"),
            'optionsLocked' => $poll->votes()->exists(),
        ]);
    }

    public function update(SavePollRequest $request, Poll $poll): RedirectResponse
    {
        $before = $poll->options->pluck('text')->all();

        DB::transaction(function () use ($request, $poll) {
            $poll->update($request->pollData());
            if ($request->has('options')) {
                $poll->options()->delete();
                $this->saveOptions($poll, $request->optionList());
            }
        });

        $changed = array_keys($poll->getChanges());
        if ($request->has('options') && $request->optionList() !== $before) {
            $changed[] = 'options';
        }
        $changed = array_values(array_diff($changed, ['updated_at']));
        if ($changed !== []) {
            $this->audit('poll.update', $poll, ['changed' => $changed]);
        }

        return redirect()->route('admin.polls.show', $poll)->with('status', 'Enquete salva.');
    }

    /** Encerra agora uma enquete aberta (o resultado fica público). */
    public function close(Poll $poll): RedirectResponse
    {
        if ($poll->status() !== 'open') {
            return back()->with('status', 'Só dá para encerrar uma enquete aberta.');
        }

        $poll->update(['ends_at' => now()]);
        $this->audit('poll.close', $poll, ['votes' => $poll->votes()->count()]);

        return redirect()->route('admin.polls.show', $poll)->with('status', 'Enquete encerrada. O resultado já aparece no site.');
    }

    public function destroy(Poll $poll): RedirectResponse
    {
        $this->audit('poll.delete', $poll, ['votes' => $poll->votes()->count(), 'results' => $poll->voteCounts()->all()]);
        $poll->delete();

        return redirect()->route('admin.polls')->with('status', 'Enquete excluída.');
    }

    /** @param  list<string>  $texts */
    private function saveOptions(Poll $poll, array $texts): void
    {
        foreach ($texts as $position => $text) {
            $poll->options()->create(['text' => $text, 'position' => $position]);
        }
    }

    /** @param  array<string, mixed>  $data */
    private function audit(string $action, Poll $poll, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'poll', 'id' => $poll->id, 'label' => $poll->title], data: $data);
    }
}
