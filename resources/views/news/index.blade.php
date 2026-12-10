@extends('layouts.app')

@section('title', 'Notícias e Atualizações')

@section('content')
    <h1 class="sr-only">{{ config('ot.name') }} — Últimas Notícias e Atualizações do Servidor</h1>

    @if ($featuredPoll)
        <x-poll.featured :poll="$featuredPoll" :voted="$featuredVoted" />
    @endif

    {{-- Últimas Atualizações --}}
    <x-panel title="Últimas Atualizações" icon="radio" body-class="tk-tickerBody">
        <div class="overflow-x-auto tk-tickerList">
            <table role="presentation" class="w-full table-fixed text-xs tk-tickerTable">
                <tbody>
                @forelse ($tickers as $item)
                    <tr class="border-b border-line hover:bg-hover cursor-pointer {{ $loop->odd ? 'bg-surface/30' : '' }} [&>td]:py-1" data-ticker-row>
                        <td class="py-1.5 px-2 w-8"><img src="{{ $item->categoryIcon() }}" alt="{{ $item->categoryLabel() }}" class="w-4 h-4 rounded object-cover"></td>
                        <td class="py-1.5 px-1 text-muted whitespace-nowrap text-[10px] w-28">{{ $item->shortDate() }}</td>
                        <td class="py-1.5 px-2">
                            <div id="ticker-{{ $item->id }}" class="tk-tickerPreview" inert>
                                <div class="html-content nc-content nc-content nc-ticker">{!! $item->tickerHtml() !!}</div>
                            </div>
                        </td>
                        <td class="py-1.5 px-1 w-8">
                            <button type="button" aria-label="Expandir atualização" aria-expanded="false" aria-controls="ticker-{{ $item->id }}" class="p-1 text-muted">
                                <x-icon name="chevron-right" class="w-3.5 h-3.5 transition-transform" />
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td class="py-3 px-3 text-muted">Nenhuma atualização publicada.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </x-panel>

    {{-- Notícias (uma por vez) --}}
    <x-panel title="Notícias" icon="newspaper" tabindex="-1" aria-label="Notícias">
        <div class="space-y-4">
            @forelse ($articles as $article)
                <x-news.article :article="$article" />
            @empty
                <div class="bg-surface border border-line rounded p-3">Nenhuma notícia publicada ainda.</div>
            @endforelse

            @if ($articles->lastPage() > 1 || $articles->total() > 0)
                <nav aria-label="Notícias" class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3">
                    <x-button icon="chevron-left" :href="$articles->previousPageUrl()" :disabled="$articles->onFirstPage()" type="button">Publicação anterior</x-button>

                    <span class="text-xs text-muted" aria-live="polite">{{ $articles->currentPage() }} / {{ $articles->lastPage() }}</span>

                    <x-button icon-right="chevron-right" :href="$articles->nextPageUrl()" :disabled="! $articles->hasMorePages()" type="button">Próxima publicação</x-button>
                </nav>
            @endif
        </div>
    </x-panel>
@endsection
