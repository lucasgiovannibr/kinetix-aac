@extends('layouts.admin')

@section('title', 'Pagamentos')

@php
    $tz = config('app.timezone');
@endphp

@section('header')
    <x-admin.page-header title="Pagamentos" :crumbs="['Financeiro' => null]" description="Pedidos da loja, códigos de resgate e assinaturas.">
        <x-slot:meta>
            <x-admin.meta icon="calendar">Mês passado: <strong>{{ $revenue['lastMonth'] }}</strong></x-admin.meta>
            <x-admin.meta icon="wallet">Desde o início: <strong>{{ $revenue['total'] }}</strong></x-admin.meta>
        </x-slot:meta>
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.payments.export', request()->query())">Exportar CSV</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    @php
        $maxDay = max(1, ...array_column($daily, 'cents'));
        $change = $revenue['change'];
        $pastDue = $subscriptions->where('status', 'past_due')->count();
    @endphp
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Receita do mês" icon="trending-up"
            :hint="$change === null ? 'Sem base no mês passado' : ($change >= 0 ? '+' : '').$change.'% sobre o mesmo período do mês passado'">{{ $revenue['month'] }}</x-admin.kpi>
        <x-admin.kpi label="Pedidos pagos no mês" icon="receipt" :hint="$revenue['average'] ? 'Ticket médio de '.$revenue['average'] : 'Nenhum pedido pago ainda'">{{ $revenue['monthOrders'] }}</x-admin.kpi>
        <x-admin.kpi label="Pagamentos concluídos" icon="badge-check"
            :hint="$revenue['conversion'] === null ? 'Sem pedidos nos últimos 30 dias' : 'Dos pedidos dos últimos 30 dias'">{{ $revenue['conversion'] === null ? '—' : $revenue['conversion'].'%' }}</x-admin.kpi>
        <x-admin.kpi label="Assinaturas ativas" icon="repeat" href="#assinaturas"
            :hint="$pastDue ? $pastDue.' com pagamento atrasado' : 'Nenhuma atrasada'" :alert="$pastDue > 0">{{ $subscriptions->count() }}</x-admin.kpi>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Receita por dia" icon="chart-column">
            <div class="rt-admin-daybars h-28" role="img" aria-label="Receita paga por dia nos últimos 30 dias">
                @foreach ($daily as $day)
                    <span title="{{ $day['date']->format('d/m') }}: {{ App\Support\Shop::money($day['cents']) }}" style="height: {{ max(4, round($day['cents'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['cents'] === 0])></span>
                @endforeach
            </div>
            <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
                <span>{{ $daily[0]['date']->format('d/m') }}</span>
                <span class="text-center">Últimos 30 dias, em {{ strtoupper(config('ot.shop.currency')) }}. Passe o mouse numa barra para ver o valor.</span>
                <span>{{ end($daily)['date']->format('d/m') }}</span>
            </p>
        </x-admin.card>

        <x-admin.card title="O que vendeu no mês" icon="chart-pie">
            @if ($byType->isEmpty())
                <x-admin.empty icon="chart-pie">Nenhuma venda neste mês.</x-admin.empty>
            @else
                <ul class="space-y-2.5">
                    @foreach ($byType as $row)
                        @php($pct = $monthCents ? round($row->cents / $monthCents * 100) : 0)
                        <li>
                            <div class="mb-0.5 flex justify-between gap-2 text-xs">
                                <span class="font-semibold">{{ $types[$row->product_type] ?? $row->product_type }} <span class="font-normal text-muted">· {{ $row->orders }} {{ $row->orders == 1 ? 'pedido' : 'pedidos' }}</span></span>
                                <span class="whitespace-nowrap">{{ App\Support\Shop::money((int) $row->cents) }} <span class="text-muted">({{ $pct }}%)</span></span>
                            </div>
                            <div class="rt-admin-progress"><span style="width: {{ $pct }}%"></span></div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-admin.card>
    </div>

    @if (($counts['uncredited'] ?? 0) > 0 && $filter !== 'uncredited')
        <x-alert type="warning" icon="clock" title="{{ $counts['uncredited'] }} {{ $counts['uncredited'] === 1 ? 'pedido pago ainda não foi creditado' : 'pedidos pagos ainda não foram creditados' }}">
            Normalmente é VIP esperando a conta sair do jogo. <a href="{{ route('admin.payments', ['status' => 'uncredited']) }}" class="rt-link">Ver pedidos</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.payments', array_filter(['type' => $type, 'search' => $search, 'from' => $from, 'to' => $to]))" :active="$filter === ''" :count="$counts['all']">Todos</x-admin.chip>
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.payments', array_filter(['status' => $key, 'type' => $type, 'search' => $search, 'from' => $from, 'to' => $to]))" :active="$filter === $key"
                        :count="$counts[$key] ?? 0" :alert="$key === 'uncredited'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.payments') }}" role="search" class="flex flex-wrap items-center gap-1.5">
                <x-input type="date" name="from" :value="$from" aria-label="Criados a partir de" title="Criados a partir de" class="w-36" />
                <span class="text-[11px] text-muted">até</span>
                <x-input type="date" name="to" :value="$to" aria-label="Criados até" title="Criados até" class="w-36" />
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
                        <th>Crédito</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr data-href="{{ route('admin.payments.show', $order) }}" class="cursor-pointer">
                            <td><a href="{{ route('admin.payments.show', $order) }}" class="rt-link">{{ $order->id }}</a></td>
                            <td class="whitespace-nowrap">{{ $order->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                            <td><a href="{{ route('admin.players.show', ['account' => $order->account_id, 'tab' => 'payments']) }}" class="rt-link">{{ $accounts[$order->account_id] ?? '#'.$order->account_id }}</a></td>
                            <td>
                                {{ $order->product_name }}
                                <span class="block text-[10px] text-muted">{{ $types[$order->product_type] ?? $order->product_type }}</span>
                            </td>
                            <td class="whitespace-nowrap text-right font-semibold">{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td>
                            <td><x-shop.order-status :order="$order" /></td>
                            <td class="whitespace-nowrap">
                                @if ($order->status !== 'paid' || (! $order->coins && ! $order->vip_days))
                                    <span class="text-muted">—</span>
                                @elseif ($order->awaitingCredit())
                                    <x-badge variant="danger" soft icon="clock">Falta creditar</x-badge>
                                @else
                                    <x-badge variant="success" soft icon="check">Creditado</x-badge>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($orders->hasPages())
            <x-slot:footer><x-pagination :paginator="$orders" label="pedidos" /></x-slot:footer>
        @endif
    </x-admin.card>

    <x-admin.card title="Assinaturas ativas" icon="repeat" flush id="assinaturas">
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
