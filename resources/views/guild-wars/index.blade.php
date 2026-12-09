@extends('layouts.app')

@section('title', 'Guerras de Guilda')

@section('content')
    <x-panel title="Guerras de Guilda" icon="swords">
        @if ($guildName)
            <p class="mb-2 text-xs">Mostrando as guerras de <strong>{{ $guildName }}</strong>. <a href="{{ route('guild-wars') }}" class="rt-link">Ver todas</a></p>
        @endif
        <p class="mb-2 text-xs font-semibold">Melhores Guildas</p>
        @if ($top->isEmpty())
            <p class="text-xs text-[var(--text-muted)]">Nenhuma guerra registrada ainda.</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                @foreach ($top as $i => $g)
                    <x-card as="a" compact href="{{ route('guilds.show', $g['name']) }}" class="text-center">
                        <span class="block text-base">{{ ['🥇', '🥈', '🥉'][$i] ?? '#'.($i + 1) }}</span>
                        <span class="block truncate text-xs font-semibold text-[var(--text-link)]">{{ $g['name'] }}</span>
                        <span class="block text-[10px] text-[var(--text-muted)]">{{ $g['wins'] }} vitórias · {{ $g['kills'] }} kills</span>
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-panel>

    <x-panel title="Guerras Ativas" icon="zap">
        @forelse ($active as $w)
            @include('guild-wars._card')
        @empty
            <p class="py-3 text-center text-xs text-[var(--text-muted)]">Nenhuma guerra ativa.</p>
        @endforelse
    </x-panel>

    <x-panel title="Histórico de Guerras" icon="hourglass">
        @forelse ($history as $w)
            @include('guild-wars._card')
        @empty
            <p class="py-3 text-center text-xs text-[var(--text-muted)]">Nenhuma guerra encerrada.</p>
        @endforelse
    </x-panel>
@endsection
