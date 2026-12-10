@extends('layouts.admin')

@section('title', 'Leilão #'.$auction->id)

@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
@endphp

@section('header')
    <x-admin.page-header :title="$auction->name" :crumbs="['Mercado' => null, 'Char Bazaar' => route('admin.bazaar')]">
        <x-slot:badges><x-bazaar.status :status="$auction->status" /></x-slot:badges>
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('bazaar.show', $auction->id)" icon="external-link" target="_blank">Ver no site</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="hash">Leilão {{ $auction->id }}</x-admin.meta>
            <x-admin.meta icon="user">Level {{ $auction->level }} · {{ $vocation }}</x-admin.meta>
            <x-admin.meta><x-coin :size="14" />Lance atual: <strong>{{ $n($auction->bid_value) }}</strong></x-admin.meta>
            <x-admin.meta icon="gavel"><strong>{{ $bids->count() }}</strong> contas deram lance</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @if ($pairCount >= 2)
        <x-alert type="warning" icon="repeat-2" title="{{ $auction->seller_name }} já vendeu {{ $pairCount }} personagens para {{ $auction->bidder_name }}">
            Pode ser normal (amigos, guild), mas também é o jeito mais comum de passar coins entre contas. Confira o histórico das duas contas.
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        <x-admin.card title="Leilão" icon="store" flush>
            <x-table variant="info">
                <tbody>
                    <tr>
                        <th>Vendedor</th>
                        <td>@if ($auction->seller_name)<a href="{{ route('admin.players.show', ['account' => $auction->seller_account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $auction->seller_name }}</a>@else — @endif</td>
                    </tr>
                    <tr>
                        <th>Maior lance</th>
                        <td>@if ($auction->bidder_name)<a href="{{ route('admin.players.show', ['account' => $auction->bidder_account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $auction->bidder_name }}</a>@else Ninguém @endif</td>
                    </tr>
                    <tr><th>Lance inicial</th><td>{{ $n($auction->start_bid) }}</td></tr>
                    <tr><th>Lance atual</th><td>{{ $n($auction->current_bid) }}</td></tr>
                    <tr><th>Taxa de anúncio</th><td>{{ $n($auction->fee) }}</td></tr>
                    <tr><th>Comissão</th><td>{{ $auction->commission_percent }}% @if ($auction->current_bid)<span class="text-muted">({{ $n($commission) }} coins)</span>@endif</td></tr>
                    @if ($auction->current_bid)
                        <tr><th>Vendedor recebe</th><td class="font-semibold">{{ $n($auction->current_bid - $commission) }} coins {{ (int) $auction->status === 3 ? '' : 'se terminar assim' }}</td></tr>
                    @endif
                </tbody>
            </x-table>
        </x-admin.card>

        <x-admin.card title="Datas" icon="calendar" flush>
            <x-table variant="info">
                <tbody>
                    @foreach ($dates as $label => $date)
                        <tr><th>{{ $label }}</th><td>{{ $date?->format('d/m/Y H:i') ?? '—' }}</td></tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    </div>

    @if ($sellerOther->isNotEmpty())
        <x-admin.card title="Outros leilões do vendedor" icon="history" flush>
            <x-table scroll class="min-w-max">
                <tbody>
                    @foreach ($sellerOther as $other)
                        <tr data-href="{{ route('admin.bazaar.show', $other->id) }}" class="cursor-pointer">
                            <td><a href="{{ route('admin.bazaar.show', $other->id) }}" class="rt-link font-semibold">{{ $other->name }}</a> <span class="text-[10px] text-muted">Level {{ $other->level }}</span></td>
                            <td class="whitespace-nowrap text-muted">{{ Illuminate\Support\Carbon::createFromTimestamp($other->end_at)->setTimezone(config('app.timezone'))->format('d/m/Y') }}</td>
                            <td class="whitespace-nowrap text-right"><x-coin :size="14" />{{ $n($other->bid_value) }}</td>
                            <td><x-bazaar.status :status="$other->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-admin.card>
    @endif

    <x-admin.card title="Lances" icon="gavel" flush>
        @if ($bids->isEmpty())
            <x-admin.empty icon="gavel">Ninguém deu lance.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>Conta</th><th class="text-right">Lance máximo</th><th class="text-right">Coins reservadas</th><th>Data</th></tr></thead>
                <tbody>
                    @foreach ($bids as $bid)
                        <tr>
                            <td>
                                <a href="{{ route('admin.players.show', ['account' => $bid->account_id, 'tab' => 'bazaar']) }}" class="rt-link">{{ $bid->account_name ?? '#'.$bid->account_id }}</a>
                                @if ($bid->account_id == $auction->bidder_account_id)<x-badge variant="success" soft class="ml-1">Maior lance</x-badge>@endif
                            </td>
                            <td class="whitespace-nowrap text-right">{{ $n($bid->bid_limit) }}</td>
                            <td class="whitespace-nowrap text-right">{{ $n($bid->reserved) }}</td>
                            <td class="whitespace-nowrap">{{ Illuminate\Support\Carbon::createFromTimestamp($bid->created_at)->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
@endsection
