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

        <div class="overflow-x-auto">
            <table class="w-full text-xs">
                <thead>
                    <tr class="bg-[var(--box-inner-bg)] border-b border-[var(--box-inner-border)]">
                        <th class="py-1.5 px-2 text-left">Mundo</th>
                        <th class="py-1.5 px-2 text-center">Online</th>
                        <th class="py-1.5 px-2 text-left">Localização</th>
                        <th class="py-1.5 px-2 text-left">Tipo de PvP</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b border-[var(--box-inner-border)] bg-[var(--box-inner-bg)]/30">
                        <td class="py-1.5 px-2"><a href="{{ route('worlds.show', $world['name']) }}" class="rt-link font-semibold">{{ $world['name'] }}</a></td>
                        <td class="py-1.5 px-2 text-center">{!! $world['up'] ? e($n($world['online'])) : '<span class="font-semibold text-[var(--color-danger)]">Offline</span>' !!}</td>
                        <td class="py-1.5 px-2">{{ $world['location'] }}</td>
                        <td class="py-1.5 px-2"><span class="wd-pvp wd-pvp-{{ \Illuminate\Support\Str::slug($world['pvp']) }}">{{ $world['pvp'] }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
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
