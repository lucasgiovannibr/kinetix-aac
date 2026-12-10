@props(['title', 'icon' => 'circle', 'variant' => 'neutral', 'date' => null, 'by' => null])
{{--
    Props:
    title: texto principal do evento
    icon: ícone da bolinha (Lucide)
    variant: cor da bolinha, como no <x-badge>: neutral | success | danger | warning | info | gold | purple
    date: quando (Carbon, timestamp do jogo ou texto; vira <x-date>)
    by: quem fez (texto)

    O slot é o detalhe do evento (opcional). Use dentro de <x-timeline>.

    <x-timeline.item title="Pedido pago" icon="credit-card" variant="success" :date="$order->paid_at">R$ 20,00 via Pix</x-timeline.item>
--}}
<li {{ $attributes->class('rt-timeline-item') }}>
    <span class="rt-timeline-dot rt-timeline-{{ $variant }}" aria-hidden="true"><x-icon :name="$icon" class="h-3 w-3" /></span>
    <div class="min-w-0">
        <p class="font-semibold">{{ $title }}</p>
        @if ($slot->isNotEmpty())<div class="rt-timeline-detail">{{ $slot }}</div>@endif
        @if ($date || $by)<p class="rt-timeline-meta">@if ($date)<x-date :value="$date" empty="—" />@endif{{ $date && $by ? ' · ' : '' }}{{ $by }}</p>@endif
    </div>
</li>
