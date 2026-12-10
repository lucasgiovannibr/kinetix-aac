@extends('layouts.admin')

@section('title', 'Economia')


@section('header')
    <x-admin.page-header title="Economia" :crumbs="['Financeiro' => null]"
        description="De onde as coins nascem, onde são gastas, quanto gold existe e como está o market. Últimos 30 dias, salvo indicação." />
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Coins criadas no mês" icon="sparkles"
            :hint="$thisMonth['paidShare'] === null ? 'Nenhuma coin criada' : $thisMonth['paidShare'].'% vieram de pagamento'"
            :alert="$thisMonth['paidShare'] !== null && $thisMonth['paidShare'] < 50"><x-number :value="$thisMonth['total']" /></x-admin.kpi>
        <x-admin.kpi label="Gastas na loja do jogo" icon="shopping-bag" :hint="App\Support\DisplayNumber::format($store['purchases']).' compras'"><x-number :value="$store['total']" /></x-admin.kpi>
        <x-admin.kpi label="Transferidas entre jogadores" icon="repeat" :hint="App\Support\DisplayNumber::format($transfers['count']).' transferências'"><x-number :value="$transfers['total']" /></x-admin.kpi>
        <x-admin.kpi label="Alertas de fraude em aberto" icon="shield-alert" :href="route('admin.fraud')" :alert="$openAlerts > 0"
            :hint="$openAlerts ? 'Revise na tela de Antifraude' : 'Nada pendente'"><x-number :value="$openAlerts" /></x-admin.kpi>
    </div>

    <x-admin.card title="Coins criadas por mês" icon="sparkles" flush>
        <x-slot:toolbar><span class="text-[11px] text-muted">Movimentar coins entre contas (Bazaar, transferências) não cria coins; aqui só entra o que aumenta o total do servidor.</span></x-slot:toolbar>
        <x-table scroll class="min-w-max">
            <thead>
                <tr>
                    <th>Mês</th><th class="text-right">Receita</th><th class="text-right">Vendidas</th><th class="text-right">Códigos</th>
                    <th class="text-right">Equipe</th><th class="text-right">Enquetes</th><th class="text-right">Outras</th><th class="text-right">Total</th><th>Pagas</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($emission as $row)
                    <tr>
                        <td class="whitespace-nowrap"><x-date :value="$row['month']" format="M/Y" /></td>
                        <td class="text-right">{{ $row['revenue'] }}</td>
                        <td class="text-right"><x-number :value="$row['sold']" /></td>
                        <td class="text-right"><x-number :value="$row['codes']" /></td>
                        <td class="text-right"><x-number :value="$row['staff']" /></td>
                        <td class="text-right"><x-number :value="$row['polls']" /></td>
                        <td class="text-right"><x-number :value="$row['other']" /></td>
                        <td class="text-right font-semibold"><x-number :value="$row['total']" /></td>
                        <td>
                            @if ($row['paidShare'] === null)
                                <span class="text-muted">—</span>
                            @else
                                <x-badge :variant="$row['paidShare'] >= 80 ? 'success' : ($row['paidShare'] >= 50 ? 'warning' : 'danger')" soft>{{ $row['paidShare'] }}%</x-badge>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-table>
        <x-slot:footer><p class="text-[11px] text-muted">"Outras" são coins dadas por comando do servidor (ADD Coins) ou por scripts. Pouca coin paga no total é sinal de coins sendo criadas sem dinheiro entrando.</p></x-slot:footer>
    </x-admin.card>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="O que compram na loja do jogo" icon="shopping-bag" flush>
            @if (! $store['top'])
                <x-admin.empty icon="shopping-bag">Nenhuma compra na loja do jogo nos últimos 30 dias.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Produto</th><th class="text-right">Compras</th><th class="text-right">Coins</th></tr></thead>
                    <tbody>
                        @foreach ($store['top'] as $item)
                            <tr><td>{{ $item['name'] }}</td><td class="text-right"><x-number :value="$item['count']" /></td><td class="text-right"><x-number :value="$item['coins']" /></td></tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>

        <x-admin.card title="Quem mais recebeu coins transferidas" icon="repeat" flush>
            @if (! $transfers['top'])
                <x-admin.empty icon="repeat">Nenhuma transferência entre jogadores nos últimos 30 dias.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Conta</th><th class="text-right">Transferências</th><th class="text-right">Coins</th></tr></thead>
                    <tbody>
                        @foreach ($transfers['top'] as $row)
                            <tr>
                                <td>@can('players.view')<a href="{{ route('admin.players.show', $row['account_id']) }}" class="rt-link">{{ $row['name'] ?? '#'.$row['account_id'] }}</a>@else{{ $row['name'] ?? '#'.$row['account_id'] }}@endcan</td>
                                <td class="text-right"><x-number :value="$row['count']" /></td>
                                <td class="text-right"><x-number :value="$row['coins']" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[1fr_2fr]">
        <x-admin.card title="Gold no banco" icon="landmark" flush>
            <x-slot:toolbar><span class="text-[11px] text-muted"><strong><x-gold :value="$gold['total']" compact /></strong> em <x-number :value="$gold['holders']" /> personagens. Gold na mochila e no depot não entra.</span></x-slot:toolbar>
            @if (! $gold['top'])
                <x-admin.empty icon="landmark">Nenhum personagem com gold no banco.</x-admin.empty>
            @else
                <x-table>
                    <thead><tr><th>Personagem</th><th class="text-right">Banco</th></tr></thead>
                    <tbody>
                        @foreach ($gold['top'] as $p)
                            <tr>
                                <td>@can('players.view')<a href="{{ route('admin.players.show', $p->account_id) }}" class="rt-link">{{ $p->name }}</a>@else{{ $p->name }}@endcan</td>
                                <td class="text-right"><x-gold :value="$p->balance" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>

        <x-admin.card title="Market: itens mais negociados" icon="scale" flush>
            <x-slot:toolbar><span class="text-[11px] text-muted"><strong><x-number :value="$market['trades']" /></strong> vendas movimentando <strong><x-gold :value="$market['volume']" compact /></strong>. Variação: preço médio dos últimos 7 dias contra o período anterior.</span></x-slot:toolbar>
            @if (! $market['top'])
                <x-admin.empty icon="scale">Nenhuma venda no market nos últimos 30 dias.</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead><tr><th>Item</th><th class="text-right">Vendas</th><th class="text-right">Gold movimentado</th><th class="text-right">Preço médio (7 dias)</th><th>Variação</th></tr></thead>
                    <tbody>
                        @foreach ($market['top'] as $item)
                            <tr>
                                <td>{{ $item['name'] }}</td>
                                <td class="text-right"><x-number :value="$item['trades']" /></td>
                                <td class="text-right"><x-gold :value="$item['volume']" compact /></td>
                                <td class="text-right"><x-gold :value="$item['recent']" /></td>
                                <td>
                                    @if ($item['change'] === null)
                                        <span class="text-muted">—</span>
                                    @else
                                        <x-badge :variant="abs($item['change']) >= 100 ? 'danger' : (abs($item['change']) >= 30 ? 'warning' : 'neutral')" soft>{{ $item['change'] > 0 ? '+' : '' }}{{ $item['change'] }}%</x-badge>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
        </x-admin.card>
    </div>
@endsection
