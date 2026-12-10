<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\Poll;
use App\Models\PollVote;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function index(Request $request)
    {
        $featuredPoll = Poll::featuredOpen()->withVoterCount()->first();

        return view('news.index', [
            'featuredPoll' => $featuredPoll,
            'featuredVoted' => $featuredPoll && $request->user()
                && PollVote::where('poll_id', $featuredPoll->id)->where('account_id', $request->user()->id)->exists(),
            'tickers' => News::published()->where('type', 'ticker')->latest('published_at')->limit(5)->get(),
            // Uma notícia por página, com "Publicação anterior / Próxima publicação".
            'articles' => News::published()->where('type', 'article')->latest('published_at')->paginate(1)->withQueryString(),
        ]);
    }

    public function show(string $slug)
    {
        $article = News::published()->where('type', 'article')
            ->where(fn ($q) => $q->where('slug', $slug)->orWhere('id', ctype_digit($slug) ? (int) $slug : 0))
            ->firstOrFail();

        return view('news.show', ['article' => $article]);
    }
}
