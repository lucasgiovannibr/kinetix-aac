@props(['label', 'icon' => null, 'large' => false])
{{--
    Props:
    label: legenda acima do número
    icon: nome do <x-icon> ao lado da legenda (opcional)
    large: número grande (cartões de resumo, como no painel da equipe)

    Número em destaque com legenda (saldo, membros, líder...).

    <x-stat label="Membros">{{ $count }}</x-stat>
    <x-stat label="Jogadores online" icon="users" large>{{ $online }}</x-stat>
--}}
<x-card compact {{ $attributes }}>
    <p class="flex items-center gap-1 text-[10px] text-muted">@if ($icon)<x-icon :name="$icon" class="h-3 w-3" />@endif{{ $label }}</p>
    <p @class(['font-bold truncate', 'text-sm' => ! $large, 'font-display text-2xl leading-tight' => $large])>{{ $slot }}</p>
</x-card>
