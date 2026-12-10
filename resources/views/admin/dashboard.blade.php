@extends('layouts.admin')

@section('title', 'Painel')

@php
    $vocations = config('ot.vocations');
    $chart = fn (array $days, string $key) => max(1, ...array_column($days, $key));
@endphp

@section('header')
    <x-admin.page-header :title="$greeting.', '.($member->account?->name ?? 'equipe')" description="Resumo do servidor e o que está esperando a equipe.">
        <x-slot:meta>
            <x-admin.meta icon="shield-check">{{ $member->role->label() }}</x-admin.meta>
            <x-admin.meta icon="globe">Mundos: {{ $member->worldsLabel() }}</x-admin.meta>
            <x-admin.meta icon="activity">Você: <strong>{{ $mine['today'] }}</strong> {{ $mine['today'] === 1 ? 'ação' : 'ações' }} hoje, {{ $mine['month'] }} em 30 dias</x-admin.meta>
            @if ($mine['tickets'])
                <x-admin.meta icon="life-buoy"><a href="{{ route('admin.tickets', ['owner' => 'mine']) }}" class="rt-link"><strong>{{ $mine['tickets'] }}</strong> {{ $mine['tickets'] === 1 ? 'ticket aberto' : 'tickets abertos' }} com você</a></x-admin.meta>
            @endif
        </x-slot:meta>
        @if ($shortcuts)
            <x-slot:actions>
                @foreach ($shortcuts as $shortcut)
                    <x-button variant="secondary" size="sm" :href="$shortcut['href']" :icon="$shortcut['icon']">{{ $shortcut['label'] }}</x-button>
                @endforeach
            </x-slot:actions>
        @endif
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
        @foreach ($kpis as $kpi)
            <x-admin.kpi :label="$kpi['label']" :icon="$kpi['icon']" :href="$kpi['href']" :hint="$kpi['hint']" :alert="$kpi['alert']">{{ $kpi['value'] }}</x-admin.kpi>
        @endforeach
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        @if ($attention)
            <x-admin.card title="Precisa de atenção" icon="bell" flush>
                <x-admin.attention :items="$attention" />
            </x-admin.card>
        @endif

        @if ($revenueDaily !== null || $accountsDaily !== null)
            <x-admin.card title="Últimos 30 dias" icon="chart-column">
                <div class="space-y-4">
                    @if ($revenueDaily !== null)
                        @php($maxRevenue = $chart($revenueDaily, 'cents'))
                        <div>
                            <p class="mb-1 flex justify-between text-[11px]"><span class="font-semibold">Receita por dia</span><a href="{{ route('admin.payments') }}" class="rt-link">Pagamentos</a></p>
                            <div class="rt-admin-daybars h-16" role="img" aria-label="Receita por dia nos últimos 30 dias">
                                @foreach ($revenueDaily as $day)
                                    <span title="{{ $day['date']->format('d/m') }}: {{ App\Support\Shop::money($day['cents'], $currency) }}" style="height: {{ max(4, round($day['cents'] / $maxRevenue * 100)) }}%" @class(['is-empty' => $day['cents'] === 0])></span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    @if ($accountsDaily !== null)
                        @php($maxAccounts = $chart($accountsDaily, 'total'))
                        <div>
                            <p class="mb-1 flex justify-between text-[11px]"><span class="font-semibold">Contas criadas por dia</span><a href="{{ route('admin.players') }}" class="rt-link">Contas</a></p>
                            <div class="rt-admin-daybars h-16" role="img" aria-label="Contas criadas por dia nos últimos 30 dias">
                                @foreach ($accountsDaily as $day)
                                    <span title="{{ $day['date']->format('d/m') }}: {{ $day['total'] }} {{ $day['total'] === 1 ? 'conta' : 'contas' }}" style="height: {{ max(4, round($day['total'] / $maxAccounts * 100)) }}%" @class(['is-empty' => $day['total'] === 0])></span>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <p class="flex justify-between text-[10px] text-muted">
                        <span>{{ now()->setTimezone(config('app.timezone'))->subDays(29)->format('d/m') }}</span>
                        <span>Passe o mouse numa barra para ver o dia</span>
                        <span>{{ now()->setTimezone(config('app.timezone'))->format('d/m') }}</span>
                    </p>
                </div>
            </x-admin.card>
        @endif
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <div class="space-y-4">
            <x-admin.card title="Mundos" icon="globe" flush>
                <x-table scroll>
                    <thead>
                        <tr>
                            <th>Mundo</th>
                            <th>Endereço</th>
                            <th>Tipo de PvP</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($worlds as $world)
                            <tr>
                                <td><a href="{{ route('worlds.show', $world['slug']) }}" class="rt-link" target="_blank">{{ $world['name'] }}</a> <span class="text-[10px] text-muted">#{{ $world['id'] }}</span></td>
                                <td class="whitespace-nowrap text-muted">{{ $world['address'] }}</td>
                                <td><x-world.pvp-badge :type="$world['pvp']" /></td>
                                <td><x-badge :variant="$world['up'] ? 'success' : 'danger'" soft>{{ $world['up'] ? 'Online' : 'Offline' }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-admin.card>

            <x-admin.card title="No jogo agora" icon="wifi" flush>
                <x-slot:toolbar><span class="text-[11px] text-muted">Personagens online, do maior para o menor level.</span></x-slot:toolbar>
                @if ($onlinePlayers->isEmpty())
                    <x-admin.empty icon="wifi-off">Ninguém online agora.</x-admin.empty>
                @else
                    <x-table>
                        <tbody>
                            @foreach ($onlinePlayers as $player)
                                <tr>
                                    <td>
                                        <a href="{{ route('characters', ['name' => $player->name]) }}" class="rt-link font-semibold" target="_blank">{{ $player->name }}</a>
                                        <span class="block text-[10px] text-muted">Level {{ $player->level }} · {{ $vocations[$player->vocation] ?? '—' }}</span>
                                    </td>
                                    <td class="text-right">
                                        @can('players.view')
                                            <x-button variant="secondary" size="sm" :href="route('admin.players.show', $player->account_id)" icon="user">Conta</x-button>
                                        @endcan
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-4">
            @if ($latestOrders !== null)
                <x-admin.card title="Últimas vendas" icon="receipt" flush>
                    <x-slot:actions><x-button variant="secondary" size="sm" :href="route('admin.payments')" icon-right="chevron-right">Ver tudo</x-button></x-slot:actions>
                    @if ($latestOrders->isEmpty())
                        <x-admin.empty icon="receipt">Nenhuma venda ainda.</x-admin.empty>
                    @else
                        <x-table>
                            <tbody>
                                @foreach ($latestOrders as $order)
                                    <tr data-href="{{ route('admin.payments.show', $order) }}" class="cursor-pointer">
                                        <td>
                                            <a href="{{ route('admin.payments.show', $order) }}" class="rt-link">{{ $order->product_name }}</a>
                                            <span class="block text-[10px] text-muted">{{ $orderAccounts[$order->account_id] ?? '#'.$order->account_id }} · {{ $order->paid_at?->locale('pt_BR')->diffForHumans() }}</span>
                                        </td>
                                        <td class="whitespace-nowrap text-right font-semibold">{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </x-table>
                    @endif
                </x-admin.card>
            @endif

            <x-admin.card title="Seu acesso" icon="shield-check">
                <details class="rt-admin-details text-xs" @if ($latestOrders === null) open @endif>
                    <summary>O que o cargo {{ $member->role->label() }} pode fazer ({{ count($permissions) }})</summary>
                    <ul class="mt-2 grid grid-cols-1 gap-1 sm:grid-cols-2">
                        @foreach ($permissions as $permission)
                            <li class="flex items-center gap-1.5"><x-icon name="check" class="h-3 w-3 shrink-0 text-success" />{{ $permission }}</li>
                        @endforeach
                    </ul>
                </details>
            </x-admin.card>
        </div>
    </div>

    @if ($recent !== null)
        <x-admin.card title="Últimas ações da equipe" icon="scroll-text" flush>
            <x-slot:actions><x-button variant="secondary" size="sm" :href="route('admin.audit', ['views' => '0'])" icon-right="chevron-right">Ver tudo</x-button></x-slot:actions>
            <x-admin.audit-table :logs="$recent" />
        </x-admin.card>
    @endif
@endsection
