<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Support\CoinLedger;
use App\Support\PollOptionImage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PollController extends Controller
{
    public function index(): View
    {
        return view('polls.index', [
            'active' => Poll::active()->withVoterCount()->orderBy('ends_at')->get(),
            'closed' => Poll::closed()->withVoterCount()->latest('ends_at')->paginate(15),
        ]);
    }

    public function show(Request $request, Poll $poll): View
    {
        abort_if($poll->starts_at->isFuture(), 404);
        $poll->load('options');
        $account = $request->user();
        $ballot = $account ? $poll->ballotOf($account->id) : [];
        $reason = $account ? $poll->ineligibilityReason($account) : null;
        $voted = $ballot !== [];

        return view('polls.show', [
            'poll' => $poll,
            'counts' => $poll->voteCounts(),
            'voters' => $poll->voterCount(),
            'ranked' => $poll->type === 'ranked' ? $poll->rankedResult() : null,
            'ballot' => $ballot,
            'canVote' => $account && $poll->isOpen() && $reason === null && (! $voted || $poll->allowsVoteChange()),
            'reward' => $account ? (int) PollVote::where('poll_id', $poll->id)->where('account_id', $account->id)->sum('reward_coins') : 0,
            'reason' => $reason,
            'showResults' => $poll->resultsVisibleTo($voted),
        ]);
    }

    public function vote(Request $request, Poll $poll): RedirectResponse
    {
        $account = $request->user();
        abort_unless($poll->isOpen(), 403);
        $poll->load('options');

        $choices = $this->choices($request, $poll);
        if (is_string($choices)) {
            return back()->withErrors(['option' => $choices]);
        }
        if ($reason = $poll->ineligibilityReason($account)) {
            return back()->withErrors(['option' => $reason]);
        }

        try {
            $outcome = DB::transaction(function () use ($poll, $account, $choices) {
                $existing = PollVote::where('poll_id', $poll->id)->where('account_id', $account->id)->lockForUpdate();
                $hadVote = $existing->exists();
                if ($hadVote && ! $poll->allowsVoteChange()) {
                    return 'already';
                }
                // A recompensa sai só no primeiro voto; ao trocar, o valor já pago segue na linha nova.
                $reward = $hadVote ? (int) $existing->sum('reward_coins') : $poll->rewardFor($choices);
                $existing->delete();
                foreach ($choices as $i => $optionId) {
                    PollVote::create([
                        'poll_id' => $poll->id, 'poll_option_id' => $optionId, 'account_id' => $account->id,
                        'preference' => $poll->type === 'ranked' ? $i + 1 : null,
                        'reward_coins' => $i === 0 ? $reward : 0,
                    ]);
                }

                return $hadVote ? 'changed' : ($reward > 0 ? "reward:{$reward}" : 'new');
            });
        } catch (UniqueConstraintViolationException) {
            $outcome = 'already';
        }

        if ($outcome === 'already') {
            return back()->withErrors(['option' => 'Sua conta já votou nesta enquete.']);
        }

        if (str_starts_with($outcome, 'reward:')) {
            $coins = (int) substr($outcome, 7);
            CoinLedger::credit($account->id, $coins, 'coins', "Enquete: {$poll->title}");

            return back()->with('status', 'Voto registrado! Você ganhou '.number_format($coins, 0, ',', '.').' coins.');
        }

        return back()->with('status', $outcome === 'changed' ? 'Voto atualizado.' : 'Voto registrado. Obrigado por participar!');
    }

    /** Imagem de uma opção (o disco é privado; a URL leva ?v=, então pode ficar em cache). */
    public function optionImage(PollOption $option): StreamedResponse
    {
        abort_unless($option->image_path && Storage::disk(PollOptionImage::DISK)->exists($option->image_path), 404);

        return Storage::disk(PollOptionImage::DISK)->response($option->image_path, null, [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    /**
     * Opções escolhidas, conferidas para o tipo da enquete (ou a mensagem de erro).
     *
     * @return list<int>|string
     */
    private function choices(Request $request, Poll $poll): array|string
    {
        $valid = $poll->options->pluck('id')->map(fn ($id) => (int) $id)->all();
        $picked = array_values(array_unique(array_map('intval', array_filter(
            (array) (in_array($poll->type, ['single', 'quiz'], true) ? [$request->input('option')] : $request->input($poll->type === 'ranked' ? 'ranking' : 'options', [])),
            fn ($id) => is_numeric($id),
        ))));

        if (array_diff($picked, $valid) !== []) {
            return 'Escolha uma das opções.';
        }

        return match ($poll->type) {
            'multiple' => match (true) {
                $picked === [] => 'Escolha pelo menos uma opção.',
                $poll->max_choices && count($picked) > $poll->max_choices => "Escolha no máximo {$poll->max_choices} opções.",
                default => $picked,
            },
            'ranked' => count($picked) === count($valid) ? $picked : 'Ordene todas as opções.',
            default => $picked === [] ? 'Escolha uma das opções.' : $picked,
        };
    }
}
