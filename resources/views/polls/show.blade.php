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
                <x-badge :variant="$open ? 'success' : 'neutral'" class="uppercase">{{ $open ? 'Aberta' : 'Encerrada' }}</x-badge>
            </div>
            <p class="mt-1 text-[10px] text-muted">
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
                <x-form.error name="option" />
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
                <x-poll.results :options="$poll->options" :counts="$counts" :my-vote="$myVote" />
            @else
                <p class="text-[11px] text-muted">O resultado aparece depois que você votar ou quando a enquete terminar.</p>
            @endif
        @endif
    </x-panel>
@endsection
