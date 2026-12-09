@props(['as' => 'div', 'title' => null, 'compact' => false])
{{--
    Props:
    as: div | a | form | section | p ...
    title: título opcional (fonte medieval)
    compact: menos espaço vertical (listas, números)

    Caixa interna "pergaminho" usada dentro de <x-panel>.

    <x-card class="mb-3">Texto</x-card>
    <x-card as="a" :href="route('guilds.show', $g)" compact>...</x-card>
    <x-card as="form" method="POST" :action="route('guilds.store')" class="space-y-4">@csrf ...</x-card>
--}}
<{{ $as }} {{ $attributes->class(['rt-card', 'rt-card-compact' => $compact]) }}>
    @if ($title)<h3 class="rt-card-title">{{ $title }}</h3>@endif
    {{ $slot }}
</{{ $as }}>
