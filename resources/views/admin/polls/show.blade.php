@extends('layouts.admin')

@section('title', 'Enquete')

@php
    $tz = config('app.timezone');
    $total = (int) $counts->sum();
@endphp

@section('header')
    <x-admin.page-header :title="$poll->title" :crumbs="['Conteúdo' => null, 'Enquetes' => route('admin.polls')]">
        <x-slot:badges><x-badge :variant="$poll->statusVariant()" soft>{{ $poll->statusLabel() }}</x-badge></x-slot:badges>
        <x-slot:actions>
            @if ($poll->status() !== 'scheduled')
                <x-button variant="secondary" size="sm" :href="route('polls.show', $poll)" icon="eye" target="_blank">Ver no site</x-button>
            @endif
            @if ($poll->status() === 'open')
                <form method="POST" action="{{ route('admin.polls.close', $poll) }}" data-confirm="Encerrar a enquete agora? Ninguém mais poderá votar e o resultado fica público.">
                    @csrf
                    <x-button variant="secondary" size="sm" icon="lock">Encerrar agora</x-button>
                </form>
            @endif
            <x-button size="sm" :href="route('admin.polls.edit', $poll)" icon="pencil">Editar</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="vote"><strong>{{ number_format($total, 0, ',', '.') }}</strong> votos</x-admin.meta>
            <x-admin.meta icon="list"><strong>{{ $poll->options->count() }}</strong> opções</x-admin.meta>
            <x-admin.meta icon="shield">{{ $poll->min_level > 0 ? 'Level '.$poll->min_level.'+ para votar' : 'Qualquer conta vota' }}</x-admin.meta>
            <x-admin.meta icon="calendar">{{ $poll->starts_at->setTimezone($tz)->format('d/m/Y H:i') }} até {{ $poll->ends_at->setTimezone($tz)->format('d/m/Y H:i') }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card title="Resultado" icon="chart-bar">
        @if ($poll->description)<p class="mb-3 whitespace-pre-line text-xs">{{ $poll->description }}</p>@endif

        @if ($poll->options->isEmpty())
            <p class="text-xs text-muted">Esta enquete não tem opções.</p>
        @else
            <x-poll.results :options="$poll->options" :counts="$counts" />
        @endif
        @if ($poll->status() === 'open')
            <p class="mt-3 text-[11px] text-muted">No site, o resultado só aparece para quem já votou ou depois que a enquete terminar.</p>
        @endif
    </x-admin.card>

    <div class="flex justify-end">
        <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" data-confirm="Excluir a enquete &quot;{{ $poll->title }}&quot; e todos os {{ $total }} votos? Não dá para desfazer.">
            @csrf
            @method('DELETE')
            <x-button variant="danger" size="sm" icon="trash-2">Excluir enquete</x-button>
        </form>
    </div>
@endsection
