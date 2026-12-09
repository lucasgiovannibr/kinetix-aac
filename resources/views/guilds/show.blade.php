@extends('layouts.app')

@section('title', $guild->name)

@section('content')
    <x-status />

    <x-panel :title="$guild->name" icon="shield">
        <div class="mb-3 flex flex-wrap gap-2">
            <x-back-link :href="route('guilds')">Voltar para Guildas</x-back-link>
            <x-button variant="secondary" size="sm" icon="swords" :href="route('guild-wars', ['guild' => $guild->id])">Guerras{{ $activeWars ? " ({$activeWars})" : '' }}</x-button>
            @auth<x-button variant="secondary" size="sm" icon="user-plus" :href="route('guilds.applications', $guild->name)">Candidaturas</x-button>@endauth
        </div>

        <div class="flex flex-col sm:flex-row gap-4">
            @include('guilds._logo', ['name' => $guild->name, 'size' => 'gd-logo-lg'])
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold">{{ $guild->name }}</h3>
                <p class="text-[11px] text-[var(--text-muted)]">Mundo: {{ config('ot.client.world_name') }} | Fundada em: {{ $founded }}</p>
                @if (trim($guild->motd) !== '')<p class="mt-2 text-xs italic">"{{ $guild->motd }}"</p>@endif
            </div>
        </div>

        <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2">
            <x-stat label="Membros">{{ $members->count() }}</x-stat>
            <x-stat label="Guild Hall">{{ $hall ?? 'Nenhuma' }}</x-stat>
            <x-stat label="Líder">@if ($leader)<a href="{{ route('characters', ['name' => $leader->name]) }}" class="rt-link">{{ $leader->name }}</a>@else — @endif</x-stat>
        </div>
    </x-panel>

    <x-panel :title="'Membros da Guilda ('.$members->count().')'" icon="users">
        <div class="overflow-x-auto">
            <table class="chr-list min-w-max">
                <thead><tr><th>Rank</th><th>Nome e Título</th><th>Vocação</th><th class="text-center">Nível</th><th class="text-right">Status</th></tr></thead>
                <tbody>
                    @php
                        $lastRank = null;
                    @endphp
                    @foreach ($members as $m)
                        <tr>
                            <td class="font-semibold">{{ $m->rank !== $lastRank ? $m->rank : '' }}</td>
                            <td><a href="{{ route('characters', ['name' => $m->name]) }}" class="rt-link">{{ $m->name }}</a>@if ($m->nick)<span class="text-[var(--text-muted)]"> ({{ $m->nick }})</span>@endif</td>
                            <td>{{ $m->vocation_name }}</td>
                            <td class="text-center">{{ $m->level }}</td>
                            <td class="text-right">{!! $m->online ? '<span class="font-semibold text-[var(--color-success)]">Online</span>' : '<span class="text-[var(--text-muted)]">Offline</span>' !!}</td>
                        </tr>
                        @php
                            $lastRank = $m->rank;
                        @endphp
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-panel>
@endsection
