<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PollController extends Controller
{
    public function index()
    {
        return view('polls.index', [
            'active' => Poll::active()->withCount('votes')->orderBy('ends_at')->get(),
            'closed' => Poll::closed()->withCount('votes')->latest('ends_at')->paginate(15),
        ]);
    }

    public function show(Request $request, Poll $poll)
    {
        abort_if($poll->starts_at->isFuture(), 404);
        $poll->load('options');
        $counts = PollVote::where('poll_id', $poll->id)->selectRaw('poll_option_id, count(*) as total')->groupBy('poll_option_id')->pluck('total', 'poll_option_id');
        $account = $request->user();
        $myVote = $account ? PollVote::where('poll_id', $poll->id)->where('account_id', $account->id)->value('poll_option_id') : null;

        return view('polls.show', [
            'poll' => $poll,
            'counts' => $counts,
            'total' => (int) $counts->sum(),
            'myVote' => $myVote,
            'canVote' => $account && $poll->isOpen() && ! $myVote && $this->eligible($poll, $account->id),
            'eligible' => $account ? $this->eligible($poll, $account->id) : false,
        ]);
    }

    public function vote(Request $request, Poll $poll)
    {
        $account = $request->user();
        abort_unless($poll->isOpen(), 403);
        $data = $request->validate(['option' => ['required', 'integer']], [], ['option' => 'opção']);
        $option = $poll->options()->whereKey($data['option'])->first();
        if (! $option) {
            return back()->withErrors(['option' => 'Escolha uma das opções.']);
        }
        if (! $this->eligible($poll, $account->id)) {
            return back()->withErrors(['option' => "É preciso ter um personagem de level {$poll->min_level} ou mais para votar."]);
        }

        try {
            PollVote::create(['poll_id' => $poll->id, 'poll_option_id' => $option->id, 'account_id' => $account->id]);
        } catch (UniqueConstraintViolationException) {
            return back()->withErrors(['option' => 'Sua conta já votou nesta enquete.']);
        }

        return back()->with('status', 'Voto registrado. Obrigado por participar!');
    }

    private function eligible(Poll $poll, int $accountId): bool
    {
        return $poll->min_level <= 0 || DB::connection('canary')->table('players')
            ->where('account_id', $accountId)->where('deletion', 0)->where('level', '>=', $poll->min_level)->exists();
    }
}
