@extends('layouts.admin')

@section('title', 'Pedido #'.$order->id)

@php
    $tz = config('app.timezone');
    $fmt = fn ($date) => $date?->setTimezone($tz)->format('d/m/Y H:i') ?? '—';
@endphp

@section('header')
    <x-admin.page-header :title="'Pedido #'.$order->id" :crumbs="['Financeiro' => null, 'Pagamentos' => route('admin.payments')]">
        <x-slot:badges><x-shop.order-status :order="$order" /></x-slot:badges>
        <x-slot:actions>
            @if ($order->awaitingCredit())
                @can('coins.manage')
                    <form method="POST" action="{{ route('admin.payments.credit', $order) }}" data-confirm="Tentar creditar agora o que falta do pedido #{{ $order->id }}?">
                        @csrf
                        <x-button variant="success" size="sm" icon="refresh-cw">Creditar agora</x-button>
                    </form>
                @endcan
            @endif
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="package">{{ $order->product_name }}</x-admin.meta>
            <x-admin.meta icon="wallet"><strong>{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</strong></x-admin.meta>
            <x-admin.meta icon="calendar">Criado em {{ $fmt($order->created_at) }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="Pedido" icon="receipt" flush>
            <x-table variant="info">
                <tbody>
                    <tr>
                        <th>Conta</th>
                        <td>
                            @if ($account)
                                <a href="{{ route('admin.players.show', ['account' => $account->id, 'tab' => 'payments']) }}" class="rt-link font-semibold">{{ $account->name }}</a>
                            @else
                                Conta #{{ $order->account_id }} (não existe mais)
                            @endif
                        </td>
                    </tr>
                    <tr><th>Produto</th><td>{{ $order->product_name }} <span class="text-muted">({{ App\Models\ShopOrder::TYPES[$order->product_type] ?? $order->product_type }})</span></td></tr>
                    <tr><th>Valor</th><td>{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td></tr>
                    <tr><th>Criado em</th><td>{{ $fmt($order->created_at) }}</td></tr>
                    <tr><th>Pago em</th><td>{{ $fmt($order->paid_at) }}</td></tr>
                    @if ($subscription)
                        <tr><th>Assinatura</th><td>{{ App\Support\Shop::subscription($subscription->product_id)['name'] ?? $subscription->product_id }} ({{ $subscription->isActive() ? 'ativa' : 'encerrada' }})</td></tr>
                    @endif
                </tbody>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Crédito na conta" icon="coins" flush>
            <x-table variant="info">
                <tbody>
                    @if ($order->coins)
                        <tr>
                            <th><x-coin :size="14" />{{ number_format($order->coins, 0, ',', '.') }} coins</th>
                            <td>
                                @if ($order->coins_credited_at)<x-badge variant="success" soft>Creditadas em {{ $fmt($order->coins_credited_at) }}</x-badge>
                                @elseif ($order->status === 'paid')<x-badge variant="danger" soft>Falta creditar</x-badge>
                                @else<span class="text-muted">Só depois do pagamento</span>@endif
                            </td>
                        </tr>
                    @endif
                    @if ($order->vip_days)
                        <tr>
                            <th>{{ $order->vip_days }} dias de VIP</th>
                            <td>
                                @if ($order->vip_credited_at)<x-badge variant="success" soft>Creditado em {{ $fmt($order->vip_credited_at) }}</x-badge>
                                @elseif ($order->status === 'paid')<x-badge variant="danger" soft>Falta creditar</x-badge> <span class="text-[11px] text-muted">Entra quando a conta sair do jogo.</span>
                                @else<span class="text-muted">Só depois do pagamento</span>@endif
                            </td>
                        </tr>
                    @endif
                    @if (! $order->coins && ! $order->vip_days)
                        <tr><th>Crédito</th><td class="text-muted">Este produto não dá coins nem VIP.</td></tr>
                    @endif
                </tbody>
            </x-table>
        </x-admin.card>
    </div>

    <x-admin.card title="Stripe" icon="credit-card" flush>
        <x-table variant="info">
            <tbody>
                <tr><th>Sessão</th><td class="break-all font-mono text-[11px]">{{ $order->stripe_session_id ?: '—' }}</td></tr>
                <tr><th>Assinatura</th><td class="break-all font-mono text-[11px]">{{ $order->stripe_subscription_id ?: '—' }}</td></tr>
                <tr><th>Fatura</th><td class="break-all font-mono text-[11px]">{{ $order->stripe_invoice_id ?: '—' }}</td></tr>
            </tbody>
        </x-table>
    </x-admin.card>

    @if ($history->isNotEmpty())
        <x-admin.card title="Ações da equipe neste pedido" icon="scroll-text" flush>
            <x-admin.audit-table :logs="$history" />
        </x-admin.card>
    @endif
@endsection
