@extends('layouts.admin')

@section('title', 'Char Bazaar')

@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $tz = config('app.timezone');
@endphp

@section('header')
    <x-admin.page-header title="Char Bazaar" :crumbs="['Mercado' => null]" description="Leilões de personagens. Os lances são dados no jogo e no site; aqui é só consulta.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" :href="route('bazaar')" icon="external-link" target="_blank">Ver no site</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="badge-check">Vendidos este mês: <strong>{{ $n($stats['sold_month']) }}</strong></x-admin.meta>
            <x-admin.meta><x-coin :size="14" />Volume do mês: <strong>{{ $n($stats['volume_month']) }}</strong></x-admin.meta>
            <x-admin.meta icon="percent">Taxas do mês: <strong>{{ $n($stats['fees_month']) }}</strong></x-admin.meta>
            <x-admin.meta icon="lock">Coins reservadas em lances: <strong>{{ $n($stats['reserved']) }}</strong></x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @if ($stuck > 0)
        <x-alert type="warning" icon="triangle-alert" title="{{ $stuck }} {{ $stuck === 1 ? 'leilão está' : 'leilões estão' }} em Processando há mais de um dia">
            O servidor deveria ter finalizado. Confira se o servidor está rodando e o log dele. <a href="{{ route('admin.bazaar', ['status' => 'processing']) }}" class="rt-link">Ver leilões</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $f)
                    <x-admin.chip :href="route('admin.bazaar', ['status' => $key, 'search' => $search])" :active="$filter === $key" :count="$f['count']">{{ $f['label'] }}</x-admin.chip>
                @endforeach
            </div>
            <x-admin.search :action="route('admin.bazaar')" :value="$search" placeholder="Personagem, vendedor ou comprador" :keep="['status' => $filter]" />
        </x-slot:actions>

        @if ($auctions->isEmpty())
            <x-admin.empty icon="store">Nenhum leilão nessa situação.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Personagem</th>
                        <th>Vendedor</th>
                        <th>Maior lance</th>
                        <th class="text-right">Lance</th>
                        <th class="text-right">Lances</th>
                        <th>Término</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($auctions as $a)
                        <tr data-href="{{ route('admin.bazaar.show', $a->id) }}" class="cursor-pointer">
                            <td class="text-muted">{{ $a->id }}</td>
                            <td>
                                <a href="{{ route('admin.bazaar.show', $a->id) }}" class="rt-link font-semibold">{{ $a->name }}</a>
                                <span class="block text-[10px] text-muted">Level {{ $a->level }} · {{ config('ot.vocations')[$a->vocation] ?? '' }}</span>
                            </td>
                            <td>{{ $a->seller_name ?? '—' }}</td>
                            <td>{{ $a->bidder_name ?? '—' }}</td>
                            <td class="whitespace-nowrap text-right font-semibold"><x-coin :size="14" />{{ $n($a->bid_value) }}</td>
                            <td class="text-right">{{ $a->bids }}</td>
                            <td class="whitespace-nowrap">{{ Illuminate\Support\Carbon::createFromTimestamp($a->end_at)->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                            <td><x-bazaar.status :status="$a->status" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($auctions->hasPages())
            <x-slot:footer><x-pagination :paginator="$auctions" label="leilões" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
