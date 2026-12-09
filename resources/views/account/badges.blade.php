@extends('layouts.app')

@section('title', 'Badges da Conta')

@php
    $groups = ['age' => 'Tempo de Conta', 'loyalty' => 'Loyalty', 'levels' => 'Soma de Levels', 'vocations' => 'Todas as Vocações', 'tournament' => 'Torneios'];
@endphp

@section('content')
    <x-panel title="Badges da Conta" icon="award">
        <x-slot:actions><a href="{{ route('account.manage') }}" class="lg-back"><x-icon name="arrow-right" class="w-3 h-3 rotate-180" />Voltar</a></x-slot:actions>
        <p class="text-xs">As badges marcadas aparecem quando outros jogadores procuram um dos seus personagens. Elas são desbloqueadas com as mesmas regras do jogo (Cyclopedia).</p>
        <p class="mt-1 text-[11px] text-[var(--text-muted)]">Desbloqueadas: {{ count($unlocked) }} de {{ count(\App\Support\AccountBadges::BADGES) }}.</p>
    </x-panel>

    <form method="POST" action="{{ route('account.badges') }}">
        @csrf
        @foreach ($groups as $type => $label)
            <x-panel :title="$label" body-class="!p-0">
                @foreach (\App\Support\AccountBadges::BADGES as $id => [$name, $badgeType, , $desc])
                    @continue($badgeType !== $type)
                    @php $isUnlocked = in_array($id, $unlocked, true); @endphp
                    <label @class(['bd-row', 'is-locked' => ! $isUnlocked])>
                        <span class="bd-icon"><x-icon :name="$isUnlocked ? 'award' : 'lock'" class="w-4 h-4" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-medium">{{ $name }}</span>
                            <span class="block text-xs text-[var(--text-muted)]">{{ $desc }}</span>
                        </span>
                        @if ($isUnlocked)
                            <span class="flex items-center gap-1.5 text-[11px]">
                                <input type="checkbox" name="visible[]" value="{{ $id }}" class="rt-check" @checked(! in_array($id, $hidden, true))>Exibir
                            </span>
                        @else
                            <span class="text-[11px] text-[var(--text-muted)]">Bloqueada</span>
                        @endif
                    </label>
                @endforeach
            </x-panel>
        @endforeach

        <div class="flex justify-center gap-2">
            <x-button :disabled="! $unlocked">Salvar</x-button>
            <x-button variant="secondary" :href="route('account.manage')">Cancelar</x-button>
        </div>
    </form>
@endsection
