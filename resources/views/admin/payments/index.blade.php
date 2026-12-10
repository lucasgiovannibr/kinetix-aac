@extends('layouts.admin')

@section('title', 'Pagamentos')

@php
    $tz = config('app.timezone');
@endphp

@section('header')
    <x-admin.page-header title="Pagamentos" :crumbs="['Financeiro' => null]" description="Pedidos da loja, códigos de resgate e assinaturas.">
        <x-slot:meta>
            <x-admin.meta icon="trending-up">Este mês: <strong>{{ $revenue['month'] }}</strong> em {{ $revenue['monthOrders'] }} pedidos</x-admin.meta>
            <x-admin.meta icon="calendar">Mês passado: <strong>{{ $revenue['lastMonth'] }}</strong></x-admin.meta>
            <x-admin.meta icon="wallet">Desde o início: <strong>{{ $revenue['total'] }}</strong></x-admin.meta>
            <x-admin.meta icon="repeat"><strong>{{ $subscriptions->count() }}</strong> assinaturas ativas</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @if (($counts['uncredited'] ?? 0) > 0 && $filter !== 'uncredited')
        <x-alert type="warning" icon="clock" title="{{ $counts['uncredited'] }} {{ $counts['uncredited'] === 1 ? 'pedido pago ainda não foi creditado' : 'pedidos pagos ainda não foram creditados' }}">
            Normalmente é VIP esperando a conta sair do jogo. <a href="{{ route('admin.payments', ['status' => 'uncredited']) }}" class="rt-link">Ver pedidos</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.payments', array_filter(['type' => $type, 'search' => $search]))" :active="$filter === ''" :count="$counts['all']">Todos</x-admin.chip>
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.payments', array_filter(['status' => $key, 'type' => $type, 'search' => $search]))" :active="$filter === $key"
                        :count="$counts[$key] ?? 0" :alert="$key === 'uncredited'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.payments') }}" role="search" class="flex flex-wrap items-center gap-1.5">
                @if ($filter !== '')<input type="hidden" name="status" value="{{ $filter }}">@endif
                <x-select name="type" :options="$types" :selected="$type" placeholder="Todos os produtos" aria-label="Produto" class="w-44" />
                <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Pedido, produto ou conta" aria-label="Buscar" class="w-52" />
                <x-button size="sm" icon="search" class="h-[30px]" aria-label="Filtrar" />
            </form>
        </x-slot:actions>

        @if ($orders->isEmpty())
            <x-admin.empty icon="receipt">Nenhum pedido encontrado com esses filtros.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Data</th>
                        <th>Conta</th>
                        <th>Produto</th>
                        <th class="text-right">Valor</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr data-href="{{ route('admin.payments.show', $order) }}" class="cursor-pointer">
                            <td><a href="{{ route('admin.payments.show', $order) }}" class="rt-link">{{ $order->id }}</a></td>
                            <td class="whitespace-nowrap">{{ $order->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                            <td>{{ $accounts[$order->account_id] ?? '#'.$order->account_id }}</td>
                            <td>
                                {{ $order->product_name }}
                                <span class="block text-[10px] text-muted">{{ $types[$order->product_type] ?? $order->product_type }}</span>
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold">{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td>
                            <td><x-shop.order-status :order="$order" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($orders->hasPages())
            <x-slot:footer><x-pagination :paginator="$orders" label="pedidos" /></x-slot:footer>
        @endif
    </x-admin.card>

    <x-admin.card title="Assinaturas ativas" icon="repeat" flush>
        @if ($subscriptions->isEmpty())
            <x-admin.empty icon="repeat">Nenhuma assinatura ativa.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>Conta</th><th>Plano</th><th>Situação</th><th>Próxima cobrança</th></tr></thead>
                <tbody>
                    @foreach ($subscriptions as $sub)
                        <tr>
                            <td><a href="{{ route('admin.players.show', ['account' => $sub->account_id, 'tab' => 'payments']) }}" class="rt-link">{{ $subscriptionAccounts[$sub->account_id] ?? '#'.$sub->account_id }}</a></td>
                            <td>{{ App\Support\Shop::subscription($sub->product_id)['name'] ?? $sub->product_id }}</td>
                            <td>
                                @if ($sub->status === 'past_due')<x-badge variant="danger" soft>Pagamento atrasado</x-badge>
                                @elseif ($sub->cancel_at_period_end)<x-badge variant="warning" soft>Cancela no fim do período</x-badge>
                                @else<x-badge variant="success" soft>Ativa</x-badge>@endif
                            </td>
                            <td class="whitespace-nowrap">{{ $sub->current_period_end?->setTimezone($tz)->format('d/m/Y') ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
@endsection
