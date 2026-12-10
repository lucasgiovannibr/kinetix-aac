@extends('layouts.admin')

@section('title', 'Coins')

@php
    $n = fn ($v) => number_format($v, 0, ',', '.');
    $keep = ['direction' => $direction, 'source' => $source, 'coin_type' => $coinType, 'search' => $search];
@endphp

@section('header')
    <x-admin.page-header title="Coins" :crumbs="['Financeiro' => null]" description="Extrato de coins de todas as contas: loja, Char Bazaar e ajustes da equipe.">
        <x-slot:meta>
            <x-admin.meta><x-coin :size="14" />Transferíveis em circulação: <strong>{{ $n($totals['transferable']) }}</strong></x-admin.meta>
            <x-admin.meta><x-coin :size="14" :transferable="false" />Não transferíveis: <strong>{{ $n($totals['coins']) }}</strong></x-admin.meta>
            <x-admin.meta icon="lock">Reservadas em lances: <strong>{{ $n($totals['reserved']) }}</strong></x-admin.meta>
            <x-admin.meta icon="arrow-down-up">Este mês: <strong class="text-success">+{{ $n($totals['month_in']) }}</strong> / <strong class="text-danger">−{{ $n($totals['month_out']) }}</strong></x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Extrato" icon="list" flush class="min-w-0">
            <x-slot:toolbar>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.coins', array_merge($keep, ['direction' => null]))" :active="$direction === ''">Tudo</x-admin.chip>
                    @foreach (App\Support\CoinLedger::DIRECTIONS as $key => $label)
                        <x-admin.chip :href="route('admin.coins', array_merge($keep, ['direction' => $key]))" :active="$direction === $key">{{ $label }}</x-admin.chip>
                    @endforeach
                </div>
                <form method="GET" action="{{ route('admin.coins') }}" role="search" class="flex flex-wrap items-center gap-1.5">
                    @if ($direction !== '')<input type="hidden" name="direction" value="{{ $direction }}">@endif
                    <x-select name="source" :options="$sources" :selected="$source" placeholder="Todas as origens" aria-label="Origem" class="w-44" />
                    <x-select name="coin_type" :options="App\Support\CoinLedger::COIN_TYPES" :selected="$coinType" placeholder="Todos os tipos" aria-label="Tipo de coin" class="w-44" />
                    <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Conta ou descrição" aria-label="Buscar" class="w-44" />
                    <x-button size="sm" icon="search" class="h-[30px]" aria-label="Filtrar" />
                </form>
            </x-slot:toolbar>
            <x-admin.coin-ledger :rows="$ledger" />
            @if ($ledger->hasPages())
                <x-slot:footer><x-pagination :paginator="$ledger" label="movimentações" /></x-slot:footer>
            @endif
        </x-admin.card>

        <div class="space-y-4">
            @if ($canAdjust)
                <x-admin.card title="Ajustar coins" icon="coins">
                    <x-admin.coin-adjust-form />
                </x-admin.card>
            @endif

            <x-admin.card title="Maiores saldos" icon="trophy" flush>
                <x-table>
                    <tbody>
                        @foreach ($richest as $row)
                            <tr>
                                <td><a href="{{ route('admin.players.show', ['account' => $row->id, 'tab' => 'coins']) }}" class="rt-link">{{ $row->name }}</a></td>
                                <td class="whitespace-nowrap text-right font-semibold"><x-coin :size="14" />{{ $n($row->total) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            </x-admin.card>
        </div>
    </div>
@endsection
