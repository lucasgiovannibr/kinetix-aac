@extends('layouts.app')

@section('title', 'Guildas')

@section('content')
    <x-status />

    <x-panel title="Guildas" icon="shield">
        <form method="GET" action="{{ route('guilds') }}" class="grid grid-cols-1 sm:grid-cols-[1fr_1fr_auto] gap-3 items-end">
            <div>
                <label class="block text-xs text-[var(--text-muted)] mb-1">Mundo</label>
                <x-select disabled title="O servidor tem um único mundo"><option>{{ config('ot.client.world_name') }}</option></x-select>
            </div>
            <div>
                <label for="gname" class="block text-xs text-[var(--text-muted)] mb-1">Buscar (Nome)</label>
                <input id="gname" type="text" name="name" value="{{ $search }}" maxlength="30" class="rt-control" placeholder="Nome da guilda">
            </div>
            <x-button size="sm" icon="search" class="h-[30px]">Buscar</x-button>
        </form>
    </x-panel>

    <x-panel :title="$search !== '' ? 'Resultado da busca' : 'Guildas Ativas em '.config('ot.client.world_name')" icon="users">
        <x-slot:actions>
            @auth<x-button variant="success" size="sm" :href="route('guilds.create')">Criar Guilda</x-button>@endauth
        </x-slot:actions>

        @if ($guilds->isEmpty())
            <p class="py-6 text-center text-xs text-[var(--text-muted)]">Nenhuma guilda encontrada.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead><tr class="bg-[var(--box-inner-bg)] border-b border-[var(--box-inner-border)]"><th class="py-1.5 px-3 text-left w-20">Logo</th><th class="py-1.5 px-3 text-left">Descrição</th><th class="py-1.5 px-3 text-right">Ações</th></tr></thead>
                    <tbody>
                        @foreach ($guilds as $i => $g)
                            <tr @class(['border-b border-[var(--box-inner-border)] hover:bg-[var(--hover-bg)]', 'bg-[var(--box-inner-bg)]/30' => $i % 2 === 0])>
                                <td class="py-2 px-3 align-top"><a href="{{ route('guilds.show', $g->name) }}" class="inline-flex">@include('guilds._logo', ['name' => $g->name])</a></td>
                                <td class="py-2 px-3 align-top">
                                    <div class="font-bold text-sm">{{ $g->name }}</div>
                                    <div class="text-[var(--text-muted)] line-clamp-3 break-words">{{ trim($g->motd) !== '' ? $g->motd : '-' }}</div>
                                    <div class="mt-0.5 text-[10px] text-[var(--text-muted)]">{{ $g->members }} {{ $g->members == 1 ? 'membro' : 'membros' }}</div>
                                </td>
                                <td class="py-2 px-3 align-top text-right"><x-button size="sm" :href="route('guilds.show', $g->name)">Ver</x-button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <x-pagination :paginator="$guilds" label="guildas" />
    </x-panel>
@endsection
