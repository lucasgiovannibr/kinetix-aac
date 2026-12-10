@extends('layouts.app')

@section('title', 'Enquetes')

@php
    $period = fn ($p) => $p->starts_at->setTimezone(config('app.timezone'))->locale('pt_BR')->translatedFormat('j M Y, H:i').' - '.$p->ends_at->setTimezone(config('app.timezone'))->locale('pt_BR')->translatedFormat('j M Y, H:i');
@endphp

@section('content')
    <x-panel title="Enquetes da Comunidade" icon="newspaper">
        <p class="text-xs">Vote nas enquetes da comunidade e faça sua voz ser ouvida! Clique em uma enquete para ver os detalhes e votar.</p>
    </x-panel>

    <x-panel title="Enquetes Ativas" icon="zap">
        @forelse ($active as $p)
            <a href="{{ route('polls.show', $p) }}" class="lg-doc mb-2">
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold text-link">{{ $p->title }}</span>
                    <span class="block text-[10px] text-muted">{{ $period($p) }} • {{ $p->voters_count }} {{ $p->voters_count === 1 ? 'voto' : 'votos' }}</span>
                </span>
                <x-button variant="success" size="sm" as="span">Votar</x-button>
            </a>
        @empty
            <p class="py-2 text-xs text-muted">Não há enquetes ativas no momento.</p>
        @endforelse
    </x-panel>

    <x-panel title="Enquetes Encerradas" icon="hourglass">
        @forelse ($closed as $p)
            <a href="{{ route('polls.show', $p) }}" class="lg-doc mb-2">
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-bold text-link">{{ $p->title }}</span>
                    <span class="block text-[10px] text-muted">{{ $period($p) }} • {{ $p->voters_count }} {{ $p->voters_count === 1 ? 'voto' : 'votos' }}</span>
                </span>
                <x-icon name="chevron-right" class="w-3.5 h-3.5 shrink-0" />
            </a>
        @empty
            <p class="py-2 text-xs text-muted">Nenhuma enquete encerrada.</p>
        @endforelse
        <x-pagination :paginator="$closed" label="enquetes" />
    </x-panel>
@endsection
