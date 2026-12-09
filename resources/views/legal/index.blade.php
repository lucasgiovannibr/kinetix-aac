@extends('layouts.app')

@section('title', 'Documentos Legais')

@section('content')
    <x-panel title="Documentos Legais" icon="file-text">
        <p class="text-xs">Nesta página você pode revisar a qualquer momento todos os documentos legais atuais do {{ config('ot.name') }}.</p>
    </x-panel>

    <x-panel title="Documentos Disponíveis" icon="book-open">
        <div class="space-y-2">
            @foreach ($documents as $slug => $doc)
                <a href="{{ route('legal.show', $slug) }}" class="lg-doc group">
                    <span class="lg-docIcon"><x-icon :name="$doc['icon'] ?? 'file-text'" class="w-4 h-4" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block text-sm font-medium group-hover:text-[var(--text-link)]">{{ $doc['title'] }}</span>
                        <span class="mt-0.5 block text-xs text-[var(--text-muted)]">{{ $doc['description'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </x-panel>
@endsection
