@extends('layouts.app')

@section('title', $poll->title)

@php
    $tz = config('app.timezone');
    $open = $poll->isOpen();
    $showResults = ! $open || $myVote;
@endphp

@section('content')
    <x-status />

    <x-panel :title="$poll->title" icon="newspaper">
        <x-back-link :href="route('polls')" class="mb-3">Voltar para Enquetes</x-back-link>

        <x-card class="mb-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold">{{ $poll->title }}</h3>
                <span @class(['rounded px-2 py-0.5 text-[10px] font-bold uppercase text-white', 'bg-[var(--color-success)]' => $open, 'bg-[#7a6f5c]' => ! $open])>{{ $open ? 'Aberta' : 'Encerrada' }}</span>
            </div>
            <p class="mt-1 text-[10px] text-[var(--text-muted)]">
                {{ $poll->starts_at->setTimezone($tz)->locale('pt_BR')->translatedFormat('j M Y, H:i') }} - {{ $poll->ends_at->setTimezone($tz)->locale('pt_BR')->translatedFormat('j M Y, H:i') }}
                • {{ $total }} votos
                @if ($poll->min_level > 0) • Para votar: personagem level {{ $poll->min_level }}+@endif
            </p>
            @if ($poll->description)<div class="mt-2 whitespace-pre-line text-xs">{{ $poll->description }}</div>@endif
        </x-card>

        @if ($canVote)
            <form method="POST" action="{{ route('polls.vote', $poll) }}" class="space-y-2">
                @csrf
                @foreach ($poll->options as $o)
                    <label class="tk-cat flex items-center gap-2">
                        <input type="radio" name="option" value="{{ $o->id }}" required>
                        <span class="text-xs font-semibold">{{ $o->text }}</span>
                    </label>
                @endforeach
                @error('option')<p class="text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                <div class="flex justify-end"><x-button>Votar</x-button></div>
            </form>
        @else
            @if ($open && ! $myVote)
                <x-card as="p" class="mb-3 text-center text-xs">
                    @guest <a href="{{ route('login') }}" class="rt-link font-semibold">Entre na sua conta</a> para votar.
                    @else
                        @unless ($eligible) É preciso ter um personagem de level {{ $poll->min_level }} ou mais para votar. @endunless
                    @endguest
                </x-card>
            @endif
            @if ($showResults)
                <p class="mb-2 text-xs font-semibold">{{ $open ? 'Resultado parcial' : 'Resultado' }}</p>
                @php $max = $counts->max() ?? 0; @endphp
                <div class="space-y-2">
                    @foreach ($poll->options as $o)
                        @php
                            $votes = (int) ($counts[$o->id] ?? 0);
                            $pct = $total ? round($votes / $total * 100, 1) : 0;
                        @endphp
                        <div>
                            <div class="flex justify-between gap-2 text-xs">
                                <span @class(['font-semibold' => $votes === $max && $max > 0])>{{ $o->text }}@if ($myVote === $o->id) <span class="text-[10px] text-[var(--color-success)]">(seu voto)</span>@endif</span>
                                <span class="whitespace-nowrap text-[var(--text-muted)]">{{ $votes }} ({{ number_format($pct, 1, ',', '') }}%)</span>
                            </div>
                            <div class="mt-0.5 h-2.5 overflow-hidden rounded border border-[var(--box-inner-border)] bg-[var(--box-inner-bg)]">
                                <span class="block h-full bg-[#2a6db5]" style="width: {{ $pct }}%"></span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-[11px] text-[var(--text-muted)]">O resultado aparece depois que você votar ou quando a enquete terminar.</p>
            @endif
        @endif
    </x-panel>
@endsection
