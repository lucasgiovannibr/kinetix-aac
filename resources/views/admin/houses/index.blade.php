@extends('layouts.admin')

@section('title', 'Casas')

@php
    $keep = ['filter' => $filter, 'town' => $town, 'search' => $search, 'sort' => $sort, 'dir' => $dir];
@endphp

@section('header')
    <x-admin.page-header title="Casas" :crumbs="['Jogadores' => null]"
        description="Quem tem cada casa, aluguel, leilões e mudanças de dono marcadas. Despejar ou transferir vale na próxima reinicialização do servidor." />
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Alugadas" icon="house" :hint="'de '.App\Support\DisplayNumber::format($summary['total']).' casas'"><x-number :value="$summary['rented']" /></x-admin.kpi>
        <x-admin.kpi label="Em leilão" icon="gavel" :href="route('admin.houses', ['filter' => 'auction'])"><x-number :value="$summary['auction']" /></x-admin.kpi>
        <x-admin.kpi label="Aluguel atrasado" icon="receipt" :href="route('admin.houses', ['filter' => 'warnings'])" :alert="$summary['warnings'] > 0"><x-number :value="$summary['warnings']" /></x-admin.kpi>
        <x-admin.kpi label="Mudanças marcadas" icon="arrow-right-left" :href="route('admin.houses', ['filter' => 'pending'])" hint="Na próxima reinicialização"><x-number :value="$summary['pending']" /></x-admin.kpi>
    </div>

    @unless ($settings['transferOnRestart'])
        <x-alert type="warning" icon="triangle-alert" title="Mudar casas pelo painel está desligado">
            O config.lua do servidor está com togglehouseTransferOnRestart = false. Com isso, despejar e transferir só funcionam dentro do jogo.
        </x-alert>
    @endunless

    <x-admin.card flush>
        <x-slot:toolbar>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filterOptions as $key => $label)
                    <x-admin.chip :href="route('admin.houses', array_merge($keep, ['filter' => $key ?: null, 'page' => null]))" :active="$filter === $key"
                        :alert="in_array($key, ['warnings', 'inactive'], true)">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-search-bar :action="route('admin.houses')" :value="$search" placeholder="Casa ou dono" input-class="w-44"
                :keep="['filter' => $filter, 'sort' => $sort, 'dir' => $dir]" :active="(bool) $town">
                <x-select name="town" :options="$towns" :selected="$town" placeholder="Todas as cidades" aria-label="Cidade" class="w-40" />
            </x-search-bar>
        </x-slot:toolbar>

        @if ($houses->isEmpty())
            <x-admin.empty icon="house">Nenhuma casa encontrada.</x-admin.empty>
        @else
            <x-table scroll>
                <thead>
                    <tr>
                        <x-table.sort column="name" :sort="$sort" :direction="$dir">Casa</x-table.sort>
                        <x-table.sort column="size" :sort="$sort" :direction="$dir" first="desc">Tamanho</x-table.sort>
                        <th>Dono</th>
                        <x-table.sort column="login" :sort="$sort" :direction="$dir">Último login</x-table.sort>
                        <x-table.sort column="rent" :sort="$sort" :direction="$dir" first="desc">Aluguel</x-table.sort>
                        <x-table.sort column="paid" :sort="$sort" :direction="$dir">Pago até</x-table.sort>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($houses as $house)
                        <tr data-href="{{ route('admin.houses.show', $house->id) }}" class="cursor-pointer">
                            <td>
                                <a href="{{ route('admin.houses.show', $house->id) }}" class="rt-link font-semibold">{{ $house->name }}</a>
                                <span class="block text-[11px] text-muted">{{ $house->town_name ?? 'Cidade '.$house->town_id }}</span>
                            </td>
                            <td class="whitespace-nowrap"><x-number :value="$house->size" /> sqm{{ $house->beds ? ' · '.$house->beds.' cama(s)' : '' }}</td>
                            <td>
                                @if ($house->owner_name)
                                    <a href="{{ route('admin.players.show', $house->owner_account) }}" class="rt-link">{{ $house->owner_name }}</a>
                                    <span class="block text-[11px] text-muted">Level <x-number :value="$house->owner_level" /></span>
                                @elseif ((int) $house->bidder > 0)
                                    <span class="text-[11px] text-muted">Lance de {{ $house->bidder_name }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-[11px]">
                                @if ($house->owner_name)
                                    <x-date :value="(int) $house->owner_lastlogin" format="relative" empty="Nunca" />
                                    @if ($house->days_until_lost !== null && $house->days_until_lost <= App\Support\Houses::INACTIVE_WARNING_DAYS)
                                        <span class="block text-danger">Perde em {{ max(0, $house->days_until_lost) }} dia(s)</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap"><x-gold :value="$house->rent" compact /></td>
                            <td class="whitespace-nowrap text-[11px]">
                                @if ((int) $house->owner > 0)
                                    <x-date :value="(int) $house->paid" format="date" empty="—" />
                                    @if ((int) $house->warnings > 0)
                                        <span class="block text-danger">{{ $house->warnings }} aviso(s) de atraso</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td><x-badge :variant="$house->status[1]" soft>{{ $house->status[0] }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($houses->hasPages())
            <x-slot:footer><x-pagination :paginator="$houses" label="Páginas de casas" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
