@props(['order'])
{{--
    Situação de um pedido da loja (App\Models\ShopOrder). Pedido pago que ainda espera crédito de coins ou VIP
    ganha um aviso "Falta creditar".

    Props:
    order: o pedido

    <x-shop.order-status :order="$order" />
--}}
<span {{ $attributes->class('inline-flex flex-wrap items-center gap-1') }}>
    <x-badge :variant="App\Models\ShopOrder::STATUS_VARIANTS[$order->status] ?? 'neutral'" soft>{{ App\Models\ShopOrder::STATUSES[$order->status] ?? $order->status }}</x-badge>
    @if ($order->awaitingCredit())<x-badge variant="danger" icon="clock">Falta creditar</x-badge>@endif
</span>
