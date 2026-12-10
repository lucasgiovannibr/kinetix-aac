@extends('layouts.admin')

@section('title', 'Contas')

@php
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $vocations = config('ot.vocations');
    $now = time();
    $maxDay = max(1, ...array_column($overview['daily'], 'total'));
    $keep = array_filter(['q' => $search, 'filter' => $filter === 'all' ? null : $filter, 'sort' => $sort === 'recent' ? null : $sort]);
@endphp

@section('header')
    <x-admin.page-header title="Contas" :crumbs="['Jogadores' => null]" description="Busque pelo número ou nome da conta, e-mail, nome de um personagem ou IP." />
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Contas" icon="users" :hint="$n($overview['new7']).' novas nos últimos 7 dias'" :href="route('admin.players', ['filter' => 'new'])">{{ $n($overview['total']) }}</x-admin.kpi>
        <x-admin.kpi label="Online agora" icon="wifi" hint="Contas com personagem no jogo" :href="route('admin.players', ['filter' => 'online'])">{{ $n($overview['online']) }}</x-admin.kpi>
        <x-admin.kpi label="Com VIP" icon="crown" :href="route('admin.players', ['filter' => 'vip'])">{{ $n($overview['vip']) }}</x-admin.kpi>
        <x-admin.kpi label="Banidas" icon="gavel" hint="Banimentos em vigor" :href="route('admin.players', ['filter' => 'banned'])">{{ $n($overview['banned']) }}</x-admin.kpi>
    </div>

    <x-admin.card title="Contas criadas por dia" icon="chart-column">
        <div class="rt-admin-daybars h-20" role="img" aria-label="Contas criadas por dia nos últimos 30 dias">
            @foreach ($overview['daily'] as $day)
                <span title="{{ $day['date']->format('d/m') }}: {{ $day['total'] }} {{ $day['total'] === 1 ? 'conta' : 'contas' }}" style="height: {{ max(4, round($day['total'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['total'] === 0])></span>
            @endforeach
        </div>
        <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
            <span>{{ $overview['daily'][0]['date']->format('d/m') }}</span>
            <span>Últimos 30 dias</span>
            <span>{{ end($overview['daily'])['date']->format('d/m') }}</span>
        </p>
    </x-admin.card>

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.players', array_merge($keep, ['filter' => $key === 'all' ? null : $key]))" :active="$filter === $key">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.players') }}" role="search" class="flex flex-wrap items-center gap-1.5">
                @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
                <x-select name="sort" :options="$sorts" :selected="$sort" aria-label="Ordenar por" class="w-44" />
                <x-input type="search" name="q" :value="$search" maxlength="60" placeholder="Sir Test, tester@example.com, 42, 10.0.0.5" aria-label="Buscar conta" class="w-64 max-w-full" autofocus />
                <x-button size="sm" icon="search" class="h-[30px]">Buscar</x-button>
            </form>
        </x-slot:actions>

        @if ($isIp)
            <x-alert type="info" icon="network" class="m-3">Contas com personagem que entrou por último no jogo pelo IP <strong>{{ $search }}</strong>.</x-alert>
        @endif

        @if ($accounts->isEmpty())
            <x-admin.empty icon="user-search">Nenhuma conta encontrada.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th class="text-right">Nº</th>
                        <th>Conta</th>
                        <th>Personagem principal</th>
                        <th class="text-right">Personagens</th>
                        <th>Último login no jogo</th>
                        <th class="text-right">Coins</th>
                        <th>Criada</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($accounts as $a)
                        <tr data-href="{{ route('admin.players.show', $a->id) }}" @class(['cursor-pointer', 'rt-admin-row-alert' => $a->banned])>
                            <td class="text-right text-muted">{{ $a->id }}</td>
                            <td>
                                <a href="{{ route('admin.players.show', $a->id) }}" class="rt-link font-semibold">{{ $a->name }}</a>
                                <span class="block text-[10px] text-muted">{{ $a->email ?: 'sem e-mail' }}</span>
                            </td>
                            <td>
                                @if ($a->main_character)
                                    {{ $a->main_character }}
                                    <span class="block text-[10px] text-muted">Level {{ $a->main_level }} · {{ $vocations[$a->main_vocation] ?? '—' }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-right">{{ $a->characters }}</td>
                            <td class="whitespace-nowrap">
                                @if ($a->online)
                                    <x-badge variant="success" soft icon="wifi">Online</x-badge>
                                @elseif ($a->last_login)
                                    <span title="{{ Illuminate\Support\Carbon::createFromTimestamp((int) $a->last_login)->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}">{{ Illuminate\Support\Carbon::createFromTimestamp((int) $a->last_login)->locale('pt_BR')->diffForHumans() }}</span>
                                @else
                                    <span class="text-muted">Nunca</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right"><x-coin :size="14" />{{ $n($a->total_coins) }}</td>
                            <td class="whitespace-nowrap">{{ $a->creation ? Illuminate\Support\Carbon::createFromTimestamp((int) $a->creation)->setTimezone(config('app.timezone'))->format('d/m/Y') : '—' }}</td>
                            <td class="whitespace-nowrap">
                                @if ($a->banned)<x-badge variant="danger" soft>Banida</x-badge>@endif
                                @if ($a->premdays > 0 || $a->lastday > $now)<x-badge variant="gold" soft>VIP</x-badge>@endif
                                @if (! $a->banned && $a->premdays <= 0 && $a->lastday <= $now)<span class="text-muted">—</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($accounts->hasPages())
            <x-slot:footer><x-pagination :paginator="$accounts" label="contas" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
