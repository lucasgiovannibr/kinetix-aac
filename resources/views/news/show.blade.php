@extends('layouts.app')

@section('title', $article->title)

@section('content')
    <x-panel title="Notícias" icon="newspaper">
        <div class="space-y-4">
            <x-news.article :article="$article" />
            <nav class="border-t border-line pt-3">
                <x-button icon="chevron-left" href="{{ route('news') }}">Voltar às notícias</x-button>
            </nav>
        </div>
    </x-panel>
@endsection
