@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <x-panel title="Notícias" icon="newspaper">
        <div class="space-y-4">
            @include('news._article', ['article' => $article])
            <nav class="border-t border-[var(--box-inner-border)] pt-3">
                <x-button icon="chevron-left" href="/news">Voltar às notícias</x-button>
            </nav>
        </div>
    </x-panel>
@endsection
