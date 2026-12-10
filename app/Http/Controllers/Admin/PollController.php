<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePollRequest;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\StaffAuditLog;
use App\Support\Bazaar;
use App\Support\PollOptionImage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Enquetes da comunidade (/polls) pelo painel da equipe. */
class PollController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists($s = (string) $request->query('status'), Poll::STATUSES) ? $s : '';
        $search = mb_substr(trim((string) $request->query('search')), 0, 60);

        $polls = Poll::query()
            ->with('options')
            ->withVoterCount()
            ->when($status === 'scheduled', fn ($q) => $q->where('starts_at', '>', now()))
            ->when($status === 'open', fn ($q) => $q->active())
            ->when($status === 'closed', fn ($q) => $q->closed())
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest('starts_at')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.polls.index', [
            'polls' => $polls, 'status' => $status, 'search' => $search, 'statuses' => Poll::STATUSES,
            'leaders' => $this->leaders($polls->getCollection()),
            'counts' => [
                '' => Poll::count(),
                'scheduled' => Poll::where('starts_at', '>', now())->count(),
                'open' => Poll::active()->count(),
                'closed' => Poll::closed()->count(),
            ],
        ]);
    }

    public function show(Request $request, Poll $poll): View
    {
        $segment = $request->query('segment') === 'level' ? 'level' : 'vocation';
        $poll->load('options');
        $counts = $poll->voteCounts();

        return view('admin.polls.show', [
            'poll' => $poll,
            'counts' => $counts,
            'voters' => $poll->voterCount(),
            'ranked' => $poll->type === 'ranked' ? $poll->rankedResult() : null,
            'lastDay' => $poll->votes()->where('created_at', '>=', now()->subDay())->distinct()->count('account_id'),
            'daily' => $this->dailyVotes($poll),
            'segment' => $segment,
            'segments' => $this->segments($poll, $segment),
            'rewardsPaid' => (int) $poll->votes()->sum('reward_coins'),
        ]);
    }

    /** Nova enquete; com ?from=id, começa como cópia de outra (texto, opções e level, sem datas). */
    public function create(Request $request): View
    {
        $source = Poll::with('options')->find($request->integer('from'));

        return view('admin.polls.form', [
            'poll' => new Poll($source ? [
                'title' => mb_substr('Cópia de '.$source->title, 0, 120),
                'description' => $source->description,
                'min_level' => $source->min_level,
                'type' => $source->type,
                'max_choices' => $source->max_choices,
                'results_visibility' => $source->results_visibility,
                'allow_vote_change' => $source->allow_vote_change,
                'vip_only' => $source->vip_only,
                'min_account_days' => $source->min_account_days,
                'explanation' => $source->explanation,
                'reward_coins' => $source->reward_coins,
                'reward_correct_only' => $source->reward_correct_only,
            ] : ['min_level' => 0, 'min_account_days' => 0]),
            'options' => $source ? $this->optionRows($source) : [],
            'optionsLocked' => false,
        ]);
    }

    public function store(SavePollRequest $request): RedirectResponse
    {
        $poll = DB::transaction(function () use ($request) {
            $poll = Poll::create($request->pollData());
            $this->saveOptions($poll, $request->optionList(), collect());

            return $poll;
        });
        $this->audit('poll.create', $poll, ['options' => $request->optionTexts()]);

        return redirect()->route('admin.polls.show', $poll)->with('status', 'Enquete criada.');
    }

    public function edit(Poll $poll): View
    {
        return view('admin.polls.form', [
            'poll' => $poll,
            'options' => $this->optionRows($poll),
            'optionsLocked' => $poll->votes()->exists(),
        ]);
    }

    public function update(SavePollRequest $request, Poll $poll): RedirectResponse
    {
        $previous = $poll->options->keyBy('id');
        $signature = fn ($options) => $options->map(fn ($o) => [$o->text, $o->description, $o->image_path])->values()->all();

        DB::transaction(function () use ($request, $poll, $previous) {
            $poll->update($request->pollData());
            if ($request->has('options')) {
                $poll->options()->delete();
                $this->saveOptions($poll, $request->optionList(), $previous);
            }
        });

        $changed = array_keys($poll->getChanges());
        if ($request->has('options')) {
            $current = $poll->options()->get();
            PollOptionImage::delete($previous->pluck('image_path')->diff($current->pluck('image_path')));
            if ($signature($current) !== $signature($previous)) {
                $changed[] = 'options';
            }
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
        PollOptionImage::deleteAll($poll->id);

        return redirect()->route('admin.polls')->with('status', 'Enquete excluída.');
    }

    /**
     * Opção na frente em cada enquete da página ("empate" quando as duas primeiras têm os mesmos votos).
     *
     * @param  Collection<int, Poll>  $polls
     * @return array<int, array{text: string, pct: float}>
     */
    private function leaders(Collection $polls): array
    {
        $votes = PollVote::whereIn('poll_id', $polls->pluck('id'))
            ->where(fn ($q) => $q->whereNull('preference')->orWhere('preference', 1))
            ->selectRaw('poll_id, poll_option_id, count(*) as total')
            ->groupBy('poll_id', 'poll_option_id')->get()->groupBy('poll_id');

        $leaders = [];
        foreach ($polls as $poll) {
            $ranked = $votes->get($poll->id)?->sortByDesc('total')->values();
            $top = $ranked?->first();
            if ($top && $poll->voters_count > 0) {
                $tied = ($ranked[1]->total ?? null) === $top->total;
                $leaders[$poll->id] = [
                    'text' => $tied ? 'empate' : (string) $poll->options->firstWhere('id', $top->poll_option_id)?->text,
                    'pct' => round($top->total / $poll->voters_count * 100, 1),
                ];
            }
        }

        return $leaders;
    }

    /**
     * Resultado por segmento: cada conta entra pelo personagem de maior level (vocação ou faixa de level de hoje).
     * No ranking conta a 1ª escolha. Linhas: [rótulo, contas, votos por opção].
     *
     * @return list<array{label: string, voters: int, counts: array<int, int>}>
     */
    private function segments(Poll $poll, string $by): array
    {
        $votes = $poll->votes()->where(fn ($q) => $q->whereNull('preference')->orWhere('preference', 1))->get(['account_id', 'poll_option_id']);
        if ($votes->isEmpty()) {
            return [];
        }

        $mains = DB::connection('canary')->table('players')->whereIn('account_id', $votes->pluck('account_id')->unique())
            ->where('deletion', 0)->orderByDesc('level')->get(['account_id', 'level', 'vocation'])->unique('account_id')->keyBy('account_id');

        $labelOf = function (int $accountId) use ($mains, $by): string {
            $main = $mains->get($accountId);
            if (! $main) {
                return 'Sem personagem';
            }
            if ($by === 'level') {
                return collect(Poll::LEVEL_BANDS)->first(fn ($band) => $main->level >= $band[0])[1] ?? Poll::LEVEL_BANDS[4][1];
            }

            return collect(Bazaar::VOCATIONS)->first(fn ($vocation) => in_array((int) $main->vocation, $vocation[1], true))[0] ?? 'Sem vocação';
        };

        $order = $by === 'level' ? array_column(Poll::LEVEL_BANDS, 1) : array_column(Bazaar::VOCATIONS, 0);

        return $votes->groupBy(fn ($vote) => $labelOf((int) $vote->account_id))
            ->map(fn ($group, $label) => [
                'label' => $label,
                'voters' => $group->pluck('account_id')->unique()->count(),
                'counts' => $group->countBy('poll_option_id')->map(fn ($n) => (int) $n)->all(),
            ])
            ->sortBy(fn ($row) => ($i = array_search($row['label'], $order, true)) === false ? 99 : $i)
            ->values()->all();
    }

    /**
     * Votos por dia desde o início (no máximo os últimos 30 dias até hoje ou até o fim).
     *
     * @return list<array{date: Carbon, votes: int}>
     */
    private function dailyVotes(Poll $poll): array
    {
        if ($poll->status() === 'scheduled') {
            return [];
        }

        $tz = config('app.timezone');
        $last = ($poll->ends_at->isPast() ? $poll->ends_at : now())->copy()->setTimezone($tz)->startOfDay();
        $first = $poll->starts_at->copy()->setTimezone($tz)->startOfDay()->max($last->copy()->subDays(29));

        $perDay = $poll->votes()->where('created_at', '>=', $first)->get(['account_id', 'created_at'])->unique('account_id')->pluck('created_at')
            ->countBy(fn ($at) => $at->copy()->setTimezone($tz)->toDateString());

        $days = [];
        for ($day = $first->copy(); $day->lte($last); $day->addDay()) {
            $days[] = ['date' => $day->copy(), 'votes' => (int) ($perDay[$day->toDateString()] ?? 0)];
        }

        return $days;
    }

    /**
     * Grava as opções na ordem. A imagem vem do upload, ou é reaproveitada de uma opção anterior (image_from):
     * da mesma enquete mantém o arquivo; de outra (ao duplicar), copia.
     *
     * @param  list<array{text: string, description: ?string, image: ?UploadedFile, image_from: ?int, remove_image: bool, correct: bool}>  $rows
     * @param  Collection<int, PollOption>  $previous  opções que a enquete tinha antes (por id)
     */
    private function saveOptions(Poll $poll, array $rows, Collection $previous): void
    {
        foreach ($rows as $position => $row) {
            $path = null;
            if ($row['image']) {
                $path = PollOptionImage::store($poll->id, $row['image']);
            } elseif (! $row['remove_image'] && $row['image_from']) {
                $source = $previous->get($row['image_from']);
                $path = $source?->image_path ?? (($other = PollOption::find($row['image_from']))?->image_path
                    ? PollOptionImage::copy($poll->id, $other->image_path) : null);
            }
            $poll->options()->create([
                'text' => $row['text'], 'description' => $row['description'], 'image_path' => $path, 'position' => $position,
                'is_correct' => $row['correct'] ?? false,
            ]);
        }
    }

    /**
     * Opções no formato do <x-form.option-list> (texto, descrição e a imagem atual).
     *
     * @return list<array{text: string, description: ?string, image_from: ?int, image_url: ?string, correct: bool}>
     */
    private function optionRows(Poll $poll): array
    {
        return $poll->options->map(fn (PollOption $option) => [
            'text' => $option->text,
            'description' => $option->description,
            'image_from' => $option->image_path ? $option->id : null,
            'image_url' => $option->imageUrl(),
            'correct' => $option->is_correct,
        ])->all();
    }

    /** @param  array<string, mixed>  $data */
    private function audit(string $action, Poll $poll, array $data = []): void
    {
        StaffAuditLog::record($action, ['type' => 'poll', 'id' => $poll->id, 'label' => $poll->title], data: $data);
    }
}
