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
    @php
        $steps = [
            ['Pedido criado', $order->created_at, 'shopping-cart', true],
            [match ($order->status) { 'failed' => 'Pagamento falhou', 'expired' => 'Checkout expirou sem pagamento', default => 'Pagamento confirmado' },
                $order->paid_at, match ($order->status) { 'failed' => 'x', 'expired' => 'clock', default => 'credit-card' }, $order->status === 'paid'],
        ];
        if ($order->coins) {
            $steps[] = [App\Support\DisplayNumber::format($order->coins).' coins creditadas', $order->coins_credited_at, 'coins', (bool) $order->coins_credited_at];
        }
        if ($order->vip_days) {
            $steps[] = [$order->vip_days.' dias de VIP creditados', $order->vip_credited_at, 'crown', (bool) $order->vip_credited_at];
        }
    @endphp
    <x-admin.card title="Andamento" icon="route">
        <ol class="rt-admin-steps">
            @foreach ($steps as [$label, $at, $icon, $done])
                <li @class(['is-done' => $done, 'is-bad' => in_array($order->status, ['failed', 'expired']) && $loop->index === 1])>
                    <span class="rt-admin-steps-dot"><x-icon :name="$icon" class="h-3.5 w-3.5" /></span>
                    <span class="text-xs font-semibold">{{ $label }}</span>
                    <span class="text-[11px] text-muted">{{ $done || $at ? $fmt($at) : ($order->status === 'pending' ? 'Aguardando' : 'Pendente') }}</span>
                </li>
            @endforeach
        </ol>
    </x-admin.card>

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
                            <th><x-coin :size="14" /><x-number :value="$order->coins" /> coins</th>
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

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="Stripe" icon="credit-card" flush>
            <x-table variant="info">
                <tbody>
                    @foreach (['Sessão' => [$order->stripe_session_id, 'checkout/sessions'], 'Assinatura' => [$order->stripe_subscription_id, 'subscriptions'], 'Fatura' => [$order->stripe_invoice_id, 'invoices']] as $label => [$id, $path])
                        <tr>
                            <th>{{ $label }}</th>
                            <td class="break-all font-mono text-[11px]">
                                @if ($id)
                                    <x-copy :value="$id" label="Copiar ID" />
                                    @if ($path !== 'checkout/sessions')
                                        <a href="{{ $stripeUrl }}/{{ $path }}/{{ $id }}" target="_blank" rel="noopener" class="rt-link ml-1 whitespace-nowrap font-sans">Abrir no Stripe <x-icon name="external-link" class="inline h-3 w-3" /></a>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Outros pedidos da conta" icon="history" flush>
            @if ($otherOrders->isEmpty())
                <x-admin.empty icon="receipt">Este é o único pedido da conta.</x-admin.empty>
            @else
                <x-table>
                    <tbody>
                        @foreach ($otherOrders as $other)
                            <tr data-href="{{ route('admin.payments.show', $other) }}" class="cursor-pointer">
                                <td><a href="{{ route('admin.payments.show', $other) }}" class="rt-link">#{{ $other->id }}</a> {{ $other->product_name }}</td>
                                <td class="whitespace-nowrap text-muted"><x-date :value="$other->created_at" format="date" /></td>
                                <td class="whitespace-nowrap text-right">{{ App\Support\Shop::money((int) $other->amount, $other->currency) }}</td>
                                <td><x-shop.order-status :order="$other" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            <x-slot:footer><p class="text-[11px] text-muted">Total pago por esta conta: <strong>{{ $accountTotal }}</strong></p></x-slot:footer>
        </x-admin.card>
    </div>

    @if ($history->isNotEmpty())
        <x-admin.card title="Ações da equipe neste pedido" icon="scroll-text" flush>
            <x-admin.audit-table :logs="$history" />
        </x-admin.card>
    @endif
@endsection
