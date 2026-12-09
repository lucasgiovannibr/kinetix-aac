@extends('layouts.app')

@section('title', 'Mundos')

@php
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
@endphp

@section('content')
    <x-panel title="Visão Geral dos Mundos" icon="users">
        @if ($world['record'] > 0)
            <p class="mb-3 text-xs">Recorde Geral: <strong>{{ $n($world['record']) }} {{ $world['record'] === 1 ? 'jogador' : 'jogadores' }}</strong> online ao mesmo tempo.</p>
        @endif

        <x-table scroll>
                <thead>
                    <tr>
                        <th>Mundo</th>
                        <th class="text-center">Online</th>
                        <th>Localização</th>
                        <th>Tipo de PvP</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><a href="{{ route('worlds.show', $world['name']) }}" class="rt-link font-semibold">{{ $world['name'] }}</a></td>
                        <td class="text-center">{!! $world['up'] ? e($n($world['online'])) : '<span class="font-semibold text-[var(--color-danger)]">Offline</span>' !!}</td>
                        <td>{{ $world['location'] }}</td>
                        <td><x-world.pvp-badge :type="$world['pvp']" /></td>
                    </tr>
                </tbody>
            </x-table>
    </x-panel>

    <x-panel title="Legenda" icon="book-open">
        <ul class="space-y-1 text-[11px]">
            <li><x-world.pvp-badge type="Optional PvP" class="mr-1" /> Só é possível atacar outro jogador se os dois estiverem em guerra de guilda.</li>
            <li><x-world.pvp-badge type="Open PvP" class="mr-1" /> Qualquer jogador fora da área de proteção pode ser atacado, com punição por mortes injustas.</li>
            <li><x-world.pvp-badge type="Retro Open PvP" class="mr-1" /> Open PvP com as regras antigas de combate e de skulls.</li>
            <li><x-world.pvp-badge type="Hardcore PvP" class="mr-1" /> Ataque livre, sem punição por mortes injustas.</li>
        </ul>
    </x-panel>
@endsection
