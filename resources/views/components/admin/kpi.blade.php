@props(['label', 'icon' => null, 'href' => null, 'hint' => null])
{{--
    Número de destaque do painel (receita, online, tickets...). Com href, o cartão inteiro vira link.

    Props:
    label: legenda acima do número
    icon: ícone ao lado da legenda
    href: página com os detalhes (opcional)
    hint: linha pequena abaixo do número (opcional)

    <x-admin.kpi label="Receita do mês" icon="trending-up" :href="route('admin.payments')" hint="12 pedidos pagos">R$ 540,00</x-admin.kpi>
--}}
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class('rt-admin-kpi') }}>
    <span class="rt-admin-kpi-label">@if ($icon)<x-icon :name="$icon" class="h-3.5 w-3.5" />@endif{{ $label }}</span>
    <span class="rt-admin-kpi-value">{{ $slot }}</span>
    @if ($hint)<span class="rt-admin-kpi-hint">{{ $hint }}</span>@endif
</{{ $tag }}>
