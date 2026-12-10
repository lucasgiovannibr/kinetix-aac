@extends('layouts.admin')

@section('title', $account['name'])

@php
    $fmt = fn ($date) => $date ? $date->format('d/m/Y H:i') : '—';
    $tz = config('app.timezone');
@endphp

@section('header')
    <x-admin.page-header :title="$account['name']" :crumbs="['Jogadores' => null, 'Contas' => route('admin.players')]">
        <x-slot:badges>
            @if ($ban)<x-badge variant="danger" icon="gavel">Banida</x-badge>@endif
            @if ($account['vip_days'] > 0)<x-badge variant="gold" soft icon="crown">VIP {{ $account['vip_days'] }} dias</x-badge>@endif
            @if ($account['staff'])<x-badge variant="info" soft>{{ $account['staff']->role->label() }}</x-badge>@endif
            @if ($characters->contains('online', true))<x-badge variant="success" soft icon="wifi">Online</x-badge>@endif
        </x-slot:badges>
        <x-slot:actions>
            @can('audit.view')
                <x-button variant="secondary" size="sm" :href="route('admin.audit', ['target' => 'account:'.$account['id']])" icon="history">Histórico no log</x-button>
            @endcan
            @if ($canAdjustCoins)
                <x-button size="sm" :href="route('admin.players.show', ['account' => $account['id'], 'tab' => 'coins'])" icon="coins">Ajustar coins</x-button>
            @endif
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="hash">Conta {{ $account['id'] }}</x-admin.meta>
            <x-admin.meta icon="users"><strong>{{ $counts['characters'] }}</strong> personagens</x-admin.meta>
            <x-admin.meta><x-coin :size="14" /><strong>{{ number_format($account['coins_transferable'], 0, ',', '.') }}</strong></x-admin.meta>
            <x-admin.meta><x-coin :size="14" :transferable="false" /><strong>{{ number_format($account['coins'], 0, ',', '.') }}</strong></x-admin.meta>
            <x-admin.meta icon="receipt">{{ $paid }} pagos</x-admin.meta>
            <x-admin.meta icon="calendar">Criada em {{ $account['created']?->format('d/m/Y') ?? '—' }}</x-admin.meta>
        </x-slot:meta>
        <x-slot:tabs><x-admin.tabs :tabs="$tabs" :current="$tab" label="Seções da conta" /></x-slot:tabs>
    </x-admin.page-header>
@endsection

@section('content')
    @if ($ban)
        <x-alert type="error" icon="gavel" title="Conta banida">
            {{ $ban->reason }} — desde {{ $fmt($ban->banned_at) }}, {{ $ban->until ? 'até '.$fmt($ban->until) : 'permanente' }}. Banida por {{ $ban->by }}.
        </x-alert>
    @endif

    @switch($tab)
        @case('overview')
            <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
                <x-admin.card title="Conta" icon="user-round" flush>
                    <x-table variant="info">
                        <tbody>
                            <tr><th>Número</th><td>{{ $account['id'] }}</td></tr>
                            <tr><th>Nome</th><td>{{ $account['name'] }}</td></tr>
                            <tr><th>E-mail</th><td class="break-all">{{ $account['email'] ?: '—' }}</td></tr>
                            <tr><th>Tipo no jogo</th><td>{{ $account['type'] }}</td></tr>
                            <tr><th>Criada em</th><td>{{ $fmt($account['created']) }}</td></tr>
                            <tr><th>Último login no site</th><td>{{ $fmt($account['web_login']) }}</td></tr>
                            <tr><th>Dias de VIP</th><td>{{ $account['vip_days'] }}</td></tr>
                        </tbody>
                    </x-table>
                </x-admin.card>

                <x-admin.card title="Segurança" icon="shield-check" flush>
                    <x-table variant="info">
                        <tbody>
                            <tr>
                                <th>Verificação em duas etapas</th>
                                <td>
                                    @if ($account['two_factor'])
                                        <x-badge variant="success" soft>{{ $account['two_factor'] === 'app' ? 'App autenticador' : 'E-mail' }}</x-badge>
                                    @else
                                        <x-badge variant="warning" soft>Desligada</x-badge>
                                    @endif
                                </td>
                            </tr>
                            <tr><th>Situação</th><td>@if ($ban)<x-badge variant="danger" soft>Banida</x-badge>@else<x-badge variant="success" soft>Sem banimento</x-badge>@endif</td></tr>
                            <tr><th>Banimentos anteriores</th><td>{{ $banHistory->count() }}</td></tr>
                            <tr><th>Contas com o mesmo IP</th><td>{{ $sharedIp->pluck('account_id')->unique()->count() }}</td></tr>
                            <tr><th>Equipe do site</th><td>{{ $account['staff'] ? $account['staff']->role->label() : 'Não' }}</td></tr>
                        </tbody>
                    </x-table>
                </x-admin.card>
            </div>

            <x-admin.card title="Ações da equipe nesta conta" icon="scroll-text" flush>
                @if ($staffActions->isEmpty())
                    <x-admin.empty icon="scroll-text">A equipe ainda não mexeu nesta conta.</x-admin.empty>
                @else
                    <x-admin.audit-table :logs="$staffActions" />
                @endif
            </x-admin.card>
            @break

        @case('characters')
            <x-admin.card flush>
                @if ($characters->isEmpty())
                    <x-admin.empty icon="users">A conta não tem personagens.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead>
                            <tr>
                                <th>Nome</th>
                                <th class="text-right">Nível</th>
                                <th>Vocação</th>
                                <th>Grupo</th>
                                <th>Último login</th>
                                <th>Último IP</th>
                                <th class="text-right">Banco</th>
                                <th>Situação</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($characters as $c)
                                <tr>
                                    <td><a href="{{ route('characters', ['name' => $c->name]) }}" class="rt-link font-semibold" target="_blank">{{ $c->name }}</a></td>
                                    <td class="text-right">{{ $c->level }}</td>
                                    <td>{{ $c->vocation_name }}</td>
                                    <td>{{ $c->group_name }}</td>
                                    <td class="whitespace-nowrap">{{ $fmt($c->last_login) }}</td>
                                    <td class="whitespace-nowrap">
                                        @if ($c->ip)
                                            <a href="{{ route('admin.players', ['q' => $c->ip]) }}" class="rt-link" title="Contas que entraram por este IP">{{ $c->ip }}</a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-right">{{ number_format($c->balance, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap">
                                        @if ($c->deletion)<x-badge variant="danger" soft>Excluído</x-badge>
                                        @elseif ($c->online)<x-badge variant="success" soft>Online</x-badge>
                                        @else<span class="text-muted">Offline</span>@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
            @break

        @case('payments')
            <x-admin.card flush>
                @if ($payments->isEmpty())
                    <x-admin.empty icon="receipt">A conta nunca comprou na loja.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>#</th><th>Data</th><th>Produto</th><th class="text-right">Valor</th><th>Situação</th></tr></thead>
                        <tbody>
                            @foreach ($payments as $order)
                                <tr @if ($canSeePayments) data-href="{{ route('admin.payments.show', $order) }}" class="cursor-pointer" @endif>
                                    <td class="text-muted">
                                        @if ($canSeePayments)<a href="{{ route('admin.payments.show', $order) }}" class="rt-link">{{ $order->id }}</a>@else{{ $order->id }}@endif
                                    </td>
                                    <td class="whitespace-nowrap">{{ $order->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                                    <td>{{ $order->product_name }}</td>
                                    <td class="whitespace-nowrap text-right">{{ App\Support\Shop::money((int) $order->amount, $order->currency) }}</td>
                                    <td><x-shop.order-status :order="$order" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
                @if ($payments->hasPages())
                    <x-slot:footer><x-pagination :paginator="$payments" label="pedidos" /></x-slot:footer>
                @endif
            </x-admin.card>
            @break

        @case('coins')
            <div @class(['grid grid-cols-1 gap-4', 'xl:grid-cols-[2fr_1fr]' => $canAdjustCoins])>
                <x-admin.card title="Extrato" icon="list" flush>
                    <x-admin.coin-ledger :rows="$ledger" :show-account="false" />
                    @if ($ledger->hasPages())
                        <x-slot:footer><x-pagination :paginator="$ledger" label="movimentações" /></x-slot:footer>
                    @endif
                </x-admin.card>
                @if ($canAdjustCoins)
                    <x-admin.card title="Ajustar coins" icon="coins" class="self-start">
                        <x-admin.coin-adjust-form :account="$accountModel" />
                    </x-admin.card>
                @endif
            </div>
            @break

        @case('bazaar')
            <x-admin.card title="Personagens vendidos" icon="store" flush>
                @if ($sold->isEmpty())
                    <x-admin.empty icon="store">A conta nunca colocou um personagem à venda.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>Leilão</th><th>Personagem</th><th>Situação</th><th class="text-right">Lance</th><th>Término</th></tr></thead>
                        <tbody>
                            @foreach ($sold as $auction)
                                <tr data-href="{{ route('admin.bazaar.show', $auction->id) }}" class="cursor-pointer">
                                    <td class="text-muted">{{ $auction->id }}</td>
                                    <td><a href="{{ route('admin.bazaar.show', $auction->id) }}" class="rt-link font-semibold">{{ $auction->name }}</a></td>
                                    <td><x-bazaar.status :status="$auction->status" /></td>
                                    <td class="whitespace-nowrap text-right"><x-coin :size="14" />{{ number_format($auction->bid_value, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap">{{ Illuminate\Support\Carbon::createFromTimestamp($auction->end_at)->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>

            <x-admin.card title="Lances dados" icon="gavel" flush>
                @if ($bids->isEmpty())
                    <x-admin.empty icon="gavel">A conta nunca deu lance.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>Leilão</th><th>Personagem</th><th>Situação</th><th class="text-right">Lance máximo</th><th class="text-right">Reservado</th><th>Data</th></tr></thead>
                        <tbody>
                            @foreach ($bids as $bid)
                                <tr data-href="{{ route('admin.bazaar.show', $bid->auction_id) }}" class="cursor-pointer">
                                    <td class="text-muted">{{ $bid->auction_id }}</td>
                                    <td>
                                        <a href="{{ route('admin.bazaar.show', $bid->auction_id) }}" class="rt-link font-semibold">{{ $bid->name }}</a>
                                        @if ($bid->bidder_account_id == $account['id'])<x-badge variant="success" soft class="ml-1">Maior lance</x-badge>@endif
                                    </td>
                                    <td><x-bazaar.status :status="$bid->status" /></td>
                                    <td class="whitespace-nowrap text-right">{{ number_format($bid->bid_limit, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap text-right">{{ number_format($bid->reserved, 0, ',', '.') }}</td>
                                    <td class="whitespace-nowrap">{{ Illuminate\Support\Carbon::createFromTimestamp($bid->created_at)->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
            @break

        @case('tickets')
            <x-admin.card flush>
                @if ($allTickets->isEmpty())
                    <x-admin.empty icon="life-buoy">A conta nunca abriu ticket.</x-admin.empty>
                @else
                    <x-table scroll class="min-w-max">
                        <thead><tr><th>#</th><th>Data</th><th>Assunto</th><th>Situação</th></tr></thead>
                        <tbody>
                            @foreach ($allTickets as $t)
                                <tr @can('tickets.reply') data-href="{{ route('admin.tickets.show', $t) }}" class="cursor-pointer" @endcan>
                                    <td class="text-muted">{{ $t->id }}</td>
                                    <td class="whitespace-nowrap">{{ $t->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                                    <td>@can('tickets.reply')<a href="{{ route('admin.tickets.show', $t) }}" class="rt-link">{{ $t->subject }}</a>@else{{ $t->subject }}@endcan</td>
                                    <td><x-ticket.status :ticket="$t" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
                @if ($allTickets->hasPages())
                    <x-slot:footer><x-pagination :paginator="$allTickets" label="tickets" /></x-slot:footer>
                @endif
            </x-admin.card>
            @break

        @case('security')
            <x-admin.card title="Histórico de banimentos" icon="gavel" flush>
                @if ($banHistory->isEmpty())
                    <x-admin.empty icon="gavel">Nenhum banimento anterior.</x-admin.empty>
                @else
                    <x-table scroll>
                        <thead><tr><th>Motivo</th><th>Banida em</th><th>Até</th><th>Por</th></tr></thead>
                        <tbody>
                            @foreach ($banHistory as $b)
                                <tr>
                                    <td>{{ $b->reason }}</td>
                                    <td class="whitespace-nowrap">{{ $fmt($b->banned_at) }}</td>
                                    <td class="whitespace-nowrap">{{ $b->until ? $fmt($b->until) : 'Permanente' }}</td>
                                    <td>{{ $b->by }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>

            <x-admin.card title="Contas com o mesmo IP" icon="network" flush>
                <x-slot:toolbar><span class="text-[11px] text-muted">Outras contas cujo último login veio de um IP desta conta.</span></x-slot:toolbar>
                @if ($sharedIp->isEmpty())
                    <x-admin.empty icon="network">Nenhuma outra conta usou esses IPs.</x-admin.empty>
                @else
                    <x-table scroll>
                        <thead><tr><th>Conta</th><th>Personagem</th><th>IP</th></tr></thead>
                        <tbody>
                            @foreach ($sharedIp as $row)
                                <tr>
                                    <td><a href="{{ route('admin.players.show', $row->account_id) }}" class="rt-link">{{ $row->account_name }}</a></td>
                                    <td>{{ $row->name }}</td>
                                    <td class="text-muted">{{ $row->ip }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-table>
                @endif
            </x-admin.card>
            @break
    @endswitch
@endsection
