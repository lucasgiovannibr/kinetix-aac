@extends('layouts.app')

@section('title', 'Notícias')

@section('content')
    <section class="frame mb-4">
        <div class="frame-head">Últimas Atualizações</div>
        <ul class="divide-y divide-gold-600/20">
            @forelse ($tickers as $item)
                <li class="flex gap-3 px-3 py-2 text-xs">
                    <span class="shrink-0 text-parch-300">{{ $item->published_at->translatedFormat('d \d\e M. \d\e Y') }}</span>
                    <span class="min-w-0 text-parch-100">
                        <strong class="text-gold-400">[{{ $item->title }}]</strong>
                        {{ \Illuminate\Support\Str::limit($item->summary, 110) }}
                    </span>
                </li>
            @empty
                <li class="px-3 py-3 text-xs text-parch-300">Nenhuma atualização publicada.</li>
            @endforelse
        </ul>
    </section>

    <section class="frame mb-2">
        <div class="frame-head">Notícias</div>
    </section>

    @forelse ($articles as $article)
        <article class="parchment mb-4 p-5">
            <h2 class="font-display text-xl font-bold text-parch-700">{{ $article->title }}</h2>
            <p class="mb-3 text-[11px] text-parch-700/80">{{ $article->published_at->translatedFormat('d \d\e F \d\e Y') }}</p>
            <div class="space-y-3 text-sm leading-relaxed">
                @foreach (preg_split("/\n{2,}/", (string) $article->body) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
            </div>
        </article>
    @empty
        <div class="parchment p-5 text-sm">Nenhuma notícia publicada ainda.</div>
    @endforelse

    {{ $articles->links() }}
@endsection
