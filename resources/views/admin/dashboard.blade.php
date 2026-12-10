@extends('layouts.admin')

@section('title', 'Painel')

@section('header')
    <x-admin.page-header :title="'Olá, '.($member->account?->name ?? 'equipe')" description="Resumo do servidor e o que está esperando a equipe.">
        <x-slot:meta>
            <x-admin.meta icon="shield-check">{{ $member->role->label() }}</x-admin.meta>
            <x-admin.meta icon="globe">Mundos: {{ $member->worldsLabel() }}</x-admin.meta>
        </x-slot:meta>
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

        <x-admin.card title="Seu acesso" icon="shield-check">
            <ul class="grid grid-cols-1 gap-1 text-xs sm:grid-cols-2">
                @foreach ($permissions as $permission)
                    <li class="flex items-center gap-1.5"><x-icon name="check" class="h-3 w-3 shrink-0 text-success" />{{ $permission }}</li>
                @endforeach
            </ul>
        </x-admin.card>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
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
    </div>

    @if ($recent !== null)
        <x-admin.card title="Últimas ações da equipe" icon="scroll-text" flush>
            <x-slot:actions><x-button variant="secondary" size="sm" :href="route('admin.audit')" icon-right="chevron-right">Ver tudo</x-button></x-slot:actions>
            <x-admin.audit-table :logs="$recent" />
        </x-admin.card>
    @endif
@endsection
