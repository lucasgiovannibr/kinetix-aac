@extends('layouts.admin')

@section('title', 'Relatórios do negócio')

@php
    $money = fn (int $cents) => App\Support\Shop::money($cents);
    $first = $series[0] ?? null;
    $last = $series ? end($series) : null;
@endphp

@section('header')
    <x-admin.page-header title="Relatórios do negócio" :crumbs="['Financeiro' => null]"
        :description="'De '.App\Support\DisplayDate::format($start, 'date').' até hoje, comparado com o período anterior do mesmo tamanho. Valores em '.strtoupper(config('ot.shop.currency')).', só pedidos pagos.'">
        <x-slot:tabs><x-admin.tabs :tabs="$periods" :current="$days" label="Período do relatório" /></x-slot:tabs>
        <x-slot:actions><x-button variant="secondary" size="sm" icon="download" :href="route('admin.business.export', ['days' => $days])">Exportar CSV</x-button></x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Receita" icon="trending-up" :hint="$totals['revenue']['trend']">{{ $money($totals['revenue']['value']) }}</x-admin.kpi>
        <x-admin.kpi label="Pedidos pagos" icon="receipt" :hint="'Média '.$money($totals['average']['value'])"><x-number :value="$totals['orders']['value']" /></x-admin.kpi>
        <x-admin.kpi label="Pagantes" icon="users" :hint="$money($totals['arppu']['value']).' por pagante'"><x-number :value="$totals['payers']['value']" /></x-admin.kpi>
        <x-admin.kpi label="Contas novas" icon="user-plus" :hint="$totals['newAccounts']['trend']"><x-number :value="$totals['newAccounts']['value']" /></x-admin.kpi>
    </div>

    <x-admin.card :title="$days > App\Support\BusinessReport::DAILY_UP_TO ? 'Receita por mês' : 'Receita por dia'" icon="chart-column">
        <x-admin.bars :bars="$revenueBars" label="Receita paga no período" money :from="$first['short'] ?? null" :to="$last['short'] ?? null" />
        <div class="mt-3 grid grid-cols-2 gap-2 text-xs sm:grid-cols-4">
            @foreach (['revenue' => 'Receita', 'orders' => 'Pedidos', 'payers' => 'Pagantes', 'average' => 'Ticket médio'] as $key => $label)
                <p><span class="text-muted">{{ $label }} no período anterior:</span>
                    <span class="font-semibold">{{ in_array($key, ['revenue', 'average'], true) ? $money($totals[$key]['previous']) : App\Support\DisplayNumber::format($totals[$key]['previous']) }}</span></p>
            @endforeach
        </div>
    </x-admin.card>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-2">
        <x-admin.card title="Quem pagou" icon="wallet">
            @if ($payers['total'] === 0)
                <x-admin.empty icon="wallet">Nenhum pagamento no período.</x-admin.empty>
            @else
                <ul class="space-y-3 text-xs">
                    <li>
                        <div class="mb-0.5 flex justify-between gap-2"><span class="font-semibold">Primeira compra <span class="font-normal text-muted">· {{ $payers['new'] }} conta(s)</span></span><span>{{ $money($payers['newRevenue']) }}</span></div>
                        <x-progress :value="$payers['new']" :max="$payers['total']" variant="success" />
                    </li>
                    <li>
                        <div class="mb-0.5 flex justify-between gap-2"><span class="font-semibold">Já tinham comprado <span class="font-normal text-muted">· {{ $payers['returning'] }} conta(s)</span></span><span>{{ $money($payers['returningRevenue']) }}</span></div>
                        <x-progress :value="$payers['returning']" :max="$payers['total']" />
                    </li>
                </ul>
            @endif
        </x-admin.card>

        <x-admin.card title="Contas novas" icon="user-plus">
            <x-admin.bars :bars="$accountBars" label="Contas criadas no período" unit="contas" :from="$first['short'] ?? null" :to="$last['short'] ?? null" />
            <p class="mt-2 text-xs">
                @if ($conversion['rate'] === null)
                    Nenhuma conta criada no período.
                @else
                    <span class="font-semibold">{{ $conversion['paying'] }} de {{ App\Support\DisplayNumber::format($conversion['created']) }}</span> contas novas ({{ $conversion['rate'] }}%) já compraram algo.
                @endif
            </p>
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-3 xl:grid-cols-[3fr_2fr]">
        <x-admin.card title="O que vendeu" icon="chart-pie" flush>
            @if ($products->isEmpty())
                <x-admin.empty icon="chart-pie">Nenhuma venda no período.</x-admin.empty>
            @else
                <x-table scroll>
                    <thead><tr><th>Produto</th><th>Tipo</th><th>Pedidos</th><th>Receita</th><th class="w-40">Parte</th></tr></thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td class="font-semibold">{{ $product->name }}</td>
                                <td>{{ $product->type }}</td>
                                <td><x-number :value="$product->orders" /></td>
                                <td class="whitespace-nowrap">{{ $money($product->revenue) }}</td>
                                <td><x-progress :value="$product->share" size="sm" :label="$product->share.'%'" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>

        <x-admin.card title="Quem mais comprou" icon="crown" flush>
            @if ($topBuyers->isEmpty())
                <x-admin.empty icon="crown">Nenhuma venda no período.</x-admin.empty>
            @else
                <x-table scroll>
                    <thead><tr><th>Conta</th><th>Pedidos</th><th>Total</th></tr></thead>
                    <tbody>
                        @foreach ($topBuyers as $buyer)
                            <tr>
                                <td><a href="{{ route('admin.players.show', $buyer->account_id) }}" class="rt-link">{{ $buyer->name }}</a></td>
                                <td><x-number :value="$buyer->orders" /></td>
                                <td class="whitespace-nowrap">{{ $money($buyer->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-3 lg:grid-cols-3">
        <x-admin.card title="Público" icon="activity" flush>
            <x-table variant="info">
                <tr><th>Contas que jogaram nos últimos 7 dias</th><td><x-number :value="$audience['active7']" /></td></tr>
                <tr><th>Contas que jogaram nos últimos 30 dias</th><td><x-number :value="$audience['active30']" /></td></tr>
                <tr><th>Online médio no período</th><td>@if ($audience['averageOnline'] === null)—@else<x-number :value="$audience['averageOnline']" />@endif</td></tr>
                <tr><th>Pico de online no período</th><td>@if ($audience['peakOnline'] === null)—@else<x-number :value="$audience['peakOnline']" />@endif</td></tr>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Assinaturas" icon="repeat" flush>
            <x-table variant="info">
                <tr><th>Ativas agora</th><td><x-number :value="$subscriptions['active']" /></td></tr>
                <tr><th>Vão cancelar no fim do ciclo</th><td @class(['text-danger' => $subscriptions['cancelling'] > 0])><x-number :value="$subscriptions['cancelling']" /></td></tr>
                <tr><th>Começaram no período</th><td><x-number :value="$subscriptions['started']" /></td></tr>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Atenção" icon="triangle-alert" flush>
            <x-table variant="info">
                <tr><th>Pagamentos contestados</th><td @class(['text-danger' => $exceptions['disputes'] > 0])><x-number :value="$exceptions['disputes']" />{{ $exceptions['disputedRevenue'] ? ' · '.$money($exceptions['disputedRevenue']) : '' }}</td></tr>
                @forelse ($exceptions['otherCurrencies'] as $currency => $cents)
                    <tr><th>Vendas em {{ strtoupper($currency) }} (fora do total)</th><td>{{ App\Support\Shop::money($cents, $currency) }}</td></tr>
                @empty
                    <tr><th>Vendas em outras moedas</th><td>Nenhuma</td></tr>
                @endforelse
            </x-table>
        </x-admin.card>
    </div>
@endsection
