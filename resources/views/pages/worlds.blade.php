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
                        <td><span class="wd-pvp wd-pvp-{{ \Illuminate\Support\Str::slug($world['pvp']) }}">{{ $world['pvp'] }}</span></td>
                    </tr>
                </tbody>
            </x-table>
    </x-panel>

    <x-panel title="Legenda" icon="book-open">
        <ul class="space-y-1 text-[11px]">
            <li><span class="wd-pvp wd-pvp-optional-pvp">Optional PvP</span> Só é possível atacar outro jogador se os dois estiverem em guerra de guilda.</li>
            <li><span class="wd-pvp wd-pvp-open-pvp">Open PvP</span> Qualquer jogador fora da área de proteção pode ser atacado, com punição por mortes injustas.</li>
            <li><span class="wd-pvp wd-pvp-retro-open-pvp">Retro Open PvP</span> Open PvP com as regras antigas de combate e de skulls.</li>
            <li><span class="wd-pvp wd-pvp-hardcore-pvp">Hardcore PvP</span> Ataque livre, sem punição por mortes injustas.</li>
        </ul>
    </x-panel>
@endsection
