@props(['type'])
{{--
    Props:
    type: tipo de PvP do mundo, como vem do config (Optional PvP, Open PvP, Retro Open PvP, Hardcore PvP...)

    Selo colorido do tipo de PvP (lista de mundos e criação de personagem).

    <x-world.pvp-badge type="Open PvP" />
--}}
@php
    $variant = match (\Illuminate\Support\Str::slug($type)) {
        'optional-pvp' => 'success',
        'open-pvp' => 'warning',
        'retro-open-pvp', 'retro-hardcore-pvp' => 'danger',
        'hardcore-pvp' => 'purple',
        default => 'neutral',
    };
@endphp
<x-badge :variant="$variant" {{ $attributes }}>{{ $type }}</x-badge>
