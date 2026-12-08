<?php

namespace App\Http\Controllers;

use App\Models\News;

class NewsController extends Controller
{
    public function index()
    {
        return view('news.index', [
            'tickers' => News::published()->where('type', 'ticker')->latest('published_at')->limit(5)->get(),
            'articles' => News::published()->where('type', 'article')->latest('published_at')->paginate(5),
        ]);
    }
}
