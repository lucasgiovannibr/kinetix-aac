@props(['label', 'icon' => null, 'href' => null, 'hint' => null, 'alert' => false])
{{--
    Número de destaque do painel (receita, online, tickets...). Com href, o cartão inteiro vira link (seta no canto).

    Props:
    label: legenda acima do número
    icon: ícone do medalhão no canto
    href: página com os detalhes (opcional)
    hint: linha de contexto abaixo do número (opcional; num grid, dê hint a todos para alinharem)
    alert: destaca o cartão em vermelho (ex.: tickets atrasados)

    <x-admin.kpi label="Receita do mês" icon="trending-up" :href="route('admin.payments')" hint="12 pedidos pagos">R$ 540,00</x-admin.kpi>
    <x-admin.kpi label="Tickets aguardando" icon="life-buoy" href="#" hint="3 há mais de 24 h" alert>8</x-admin.kpi>
--}}
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['rt-admin-kpi', 'is-alert' => $alert]) }}>
    @if ($icon)<span class="rt-admin-kpi-icon" aria-hidden="true"><x-icon :name="$icon" class="h-4 w-4" /></span>@endif
    <span class="rt-admin-kpi-label">{{ $label }}</span>
    <span class="rt-admin-kpi-value">{{ $slot }}</span>
    @if ($hint)<span class="rt-admin-kpi-hint">{{ $hint }}</span>@endif
    @if ($href)<x-icon name="arrow-up-right" class="rt-admin-kpi-go h-3.5 w-3.5" />@endif
</{{ $tag }}>
