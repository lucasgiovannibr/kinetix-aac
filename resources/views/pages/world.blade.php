@extends('layouts.app')

@section('title', 'Mundo '.$world['name'])

@php
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $url = fn (array $q) => route('worlds.show', $world['name']).'?'.http_build_query(array_filter($q));
@endphp

@section('content')
    <x-panel :title="'Informações do Mundo - '.$world['name']" icon="users">
        <x-back-link :href="route('worlds')" class="mb-3">Voltar para Visão Geral</x-back-link>
        <table class="mng-info">
            <tbody>
                <tr><th>Status:</th><td>{!! $world['up'] ? '<span class="font-semibold text-[var(--color-success)]">Online</span>' : '<span class="font-semibold text-[var(--color-danger)]">Offline</span>' !!}</td></tr>
                <tr><th>Jogadores Online:</th><td>{{ $n($world['online']) }}</td></tr>
                @if ($world['record'] > 0)<tr><th>Recorde Online:</th><td>{{ $n($world['record']) }} {{ $world['record'] === 1 ? 'jogador' : 'jogadores' }}</td></tr>@endif
                <tr><th>Localização:</th><td>{{ $world['location'] }}</td></tr>
                <tr><th>Tipo de PvP:</th><td>{{ $world['pvp'] }}</td></tr>
                @if ($world['created'])<tr><th>Data de Criação:</th><td>{{ $world['created']->translatedFormat('j \d\e M. \d\e Y') }}</td></tr>@endif
            </tbody>
        </table>
    </x-panel>

    <x-panel :title="'Jogadores Online ('.$n($world['online']).')'" icon="users">
        <nav class="mb-3 flex flex-wrap gap-1 text-[11px]" aria-label="Filtrar por letra">
            <a href="{{ $url(['sort' => $sort === 'name' ? null : $sort]) }}" class="tk-filter {{ $letter === '' ? 'is-active' : '' }}">Todos</a>
            @foreach (range('A', 'Z') as $l)
                <a href="{{ $url(['letter' => $l, 'sort' => $sort === 'name' ? null : $sort]) }}" class="tk-filter !px-1.5 {{ $letter === $l ? 'is-active' : '' }}">{{ $l }}</a>
            @endforeach
        </nav>

        @if ($players->isEmpty())
            <p class="py-4 text-center text-xs text-[var(--text-muted)]">Nenhum jogador online{{ $letter ? " com a letra {$letter}" : '' }}.</p>
        @else
            <div class="overflow-x-auto">
                <table class="chr-list min-w-max">
                    <thead>
                        <tr>
                            @foreach (['name' => 'Nome', 'level' => 'Nível', 'vocation' => 'Vocação'] as $key => $label)
                                <th @class(['text-center' => $key === 'level'])><a href="{{ $url(['letter' => $letter, 'sort' => $key === 'name' ? null : $key]) }}" class="hover:underline">{{ $label }}{{ $sort === $key ? ' ▾' : '' }}</a></th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($players as $p)
                            <tr>
                                <td><a href="{{ route('characters', ['name' => $p->name]) }}" class="rt-link">{{ $p->name }}</a></td>
                                <td class="text-center">{{ $p->level }}</td>
                                <td>{{ config('ot.vocations')[$p->vocation] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>
@endsection
