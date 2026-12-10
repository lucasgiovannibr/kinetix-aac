@extends('layouts.app')

@section('title', 'Loja')

@php
    $coinsName = config('ot.shop.coins_name');
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
@endphp

@section('content')
    <x-panel title="Loja" icon="coins">
        <x-status />
        @error('shop')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="refresh" :href="route('shop.subscriptions')">Assinaturas</x-button>
        </x-slot:actions>
        <x-shop.not-configured :configured="$configured" />
        <x-shop.steps :step="1" />

        <div class="mb-3 grid grid-cols-2 gap-2">
            <x-stat label="Seu saldo" class="text-center"><span class="inline-flex items-center gap-1"><x-coin />{{ $n($balance['coins']) }} {{ $coinsName }}</span></x-stat>
            <x-stat label="VIP restante" class="text-center">{{ $balance['vip_days'] }} {{ $balance['vip_days'] === 1 ? 'dia' : 'dias' }}</x-stat>
        </div>

        <h3 class="mb-2 text-xs font-bold">{{ $coinsName }}</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach (config('ot.shop.packages') as $p)
                <a href="{{ route('shop.review', $p['id']) }}" class="sh-card">
                    <x-coin :size="24" class="mx-auto block" />
                    <span class="mt-1 block text-sm font-bold">{{ $n($p['coins']) }}</span>
                    <span class="block text-[10px] text-muted">{{ $coinsName }}</span>
                    @if (! empty($p['bonus']))<x-badge variant="success" class="absolute top-1.5 right-1.5">+{{ $n($p['bonus']) }} bônus</x-badge>@endif
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }}</span>
                </a>
            @endforeach
        </div>

        <h3 class="mt-4 mb-2 text-xs font-bold">Tempo VIP</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            @foreach (config('ot.shop.vip') as $p)
                <a href="{{ route('shop.review', $p['id']) }}" class="sh-card">
                    <x-icon name="crown" class="w-7 h-7 mx-auto text-coin" />
                    <span class="mt-1 block text-sm font-bold">{{ $p['days'] }} dias</span>
                    <span class="block text-[10px] text-muted">de VIP</span>
                    <span class="sh-price">{{ \App\Support\Shop::money($p['price']) }}</span>
                </a>
            @endforeach
        </div>
        <p class="mt-2 text-[10px] text-muted">Veja o que o VIP oferece na página <a href="{{ route('vip') }}" class="rt-link">VIP</a>. Prefere renovar todo mês? Veja as <a href="{{ route('shop.subscriptions') }}" class="rt-link">assinaturas</a>.</p>
    </x-panel>

    @if ($orders->isNotEmpty())
        <x-panel title="Suas Compras" icon="ticket" id="historico">
            <x-table scroll class="min-w-max">
                    <thead><tr><th>#</th><th>Produto</th><th>Valor</th><th>Data</th><th class="text-right">Situação</th></tr></thead>
                    <tbody>
                        @foreach ($orders as $o)
                            <tr>
                                <td>{{ $o->id }}</td>
                                <td><a href="{{ route('shop.done', $o) }}" class="rt-link">{{ $o->product_name }}</a></td>
                                <td>{{ \App\Support\Shop::money($o->amount, $o->currency) }}</td>
                                <td class="whitespace-nowrap">{{ $o->created_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                                <td class="text-right">{{ $o->awaitingCredit() ? 'Pago (aguardando crédito)' : (\App\Models\ShopOrder::STATUSES[$o->status] ?? $o->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        </x-panel>
    @endif
@endsection
