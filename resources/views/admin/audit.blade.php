@extends('layouts.admin')

@section('title', 'Log de auditoria')

@php
    $keep = array_filter([
        'actor' => $actor, 'action' => $action, 'group' => $group, 'from' => $from, 'to' => $to, 'search' => $search,
        'target' => $target ? implode(':', $target) : null, 'views' => $views ? null : '0',
    ], fn ($v) => $v !== null && $v !== '');
    $maxDay = max(1, ...array_column($daily, 'total'));
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
@endphp

@section('header')
    <x-admin.page-header title="Log de auditoria" :crumbs="['Sistema' => null]"
        description="Tudo o que a equipe faz pelo site ou pelo terminal. Os registros não podem ser alterados nem apagados.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.audit.export', $keep)">Exportar CSV</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="list"><strong>{{ $n($logs->total()) }}</strong> {{ $logs->total() === 1 ? 'registro' : 'registros' }}{{ $filtered ? ' com estes filtros' : '' }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Ações hoje" icon="calendar-check" :href="route('admin.audit', ['from' => now()->setTimezone(config('app.timezone'))->format('Y-m-d')])">{{ $n($stats['today']) }}</x-admin.kpi>
        <x-admin.kpi label="Ações em 7 dias" icon="activity" hint="Inclui fichas de conta abertas">{{ $n($stats['week']) }}</x-admin.kpi>
        <x-admin.kpi label="Membros ativos" icon="users" hint="Fizeram algo nos últimos 7 dias">{{ $stats['activeMembers'] }}</x-admin.kpi>
        <x-admin.kpi label="Ações sensíveis em 7 dias" icon="shield-alert" hint="Coins, créditos, cargos e banimentos">{{ $n($stats['sensitiveWeek']) }}</x-admin.kpi>
    </div>

    <x-admin.card title="Ações por dia" icon="chart-column">
        <div class="rt-admin-daybars h-20" role="img" aria-label="Ações por dia nos últimos 30 dias">
            @foreach ($daily as $day)
                <span title="{{ $day['date']->format('d/m') }}: {{ $day['total'] }} {{ $day['total'] === 1 ? 'ação' : 'ações' }}" style="height: {{ max(4, round($day['total'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['total'] === 0])></span>
            @endforeach
        </div>
        <p class="mt-1 flex justify-between gap-2 text-[10px] text-muted">
            <span><x-date :value="$daily[0]['date']" format="day" /></span>
            <span class="text-center">Últimos 30 dias, com os filtros de quem, ação e alvo.</span>
            <span><x-date :value="end($daily)['date']" format="day" /></span>
        </p>
    </x-admin.card>

    @if ($target)
        <x-alert type="info" icon="history">
            Mostrando só o histórico de <strong>{{ $targetLabel ?? $target[0].' #'.$target[1] }}</strong>.
            <a href="{{ route('admin.audit', array_diff_key($keep, ['target' => 1])) }}" class="rt-link">Ver tudo</a>
        </x-alert>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="flex w-full flex-col gap-2">
                <div class="flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.audit', array_diff_key($keep, ['group' => 1, 'action' => 1]))" :active="$group === '' && $action === ''">Todas</x-admin.chip>
                    @foreach ($groups as $key => $label)
                        <x-admin.chip :href="route('admin.audit', array_merge(array_diff_key($keep, ['action' => 1]), ['group' => $key]))" :active="$group === $key">{{ $label }}</x-admin.chip>
                    @endforeach
                    <x-admin.chip :href="route('admin.audit', $views ? array_merge($keep, ['views' => '0']) : array_diff_key($keep, ['views' => 1]))" :active="! $views">Sem fichas abertas</x-admin.chip>
                </div>
                <form method="GET" action="{{ route('admin.audit') }}" class="flex flex-wrap items-center gap-1.5">
                    @if ($group !== '')<input type="hidden" name="group" value="{{ $group }}">@endif
                    @if ($target)<input type="hidden" name="target" value="{{ implode(':', $target) }}">@endif
                    @if (! $views)<input type="hidden" name="views" value="0">@endif
                    <x-select name="actor" :options="$actors" :selected="$actor" placeholder="Toda a equipe" aria-label="Quem" class="w-40" />
                    <x-select name="action" :options="$actions" :selected="$action" placeholder="Todas as ações" aria-label="Ação" class="w-44" />
                    <x-input type="date" name="from" :value="$from" aria-label="De" title="De" class="w-36" />
                    <x-input type="date" name="to" :value="$to" aria-label="Até" title="Até" class="w-36" />
                    <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Alvo, motivo ou IP" aria-label="Buscar" class="w-44" />
                    <x-button size="sm" icon="search" class="h-[30px]">Filtrar</x-button>
                    @if ($filtered)
                        <x-button variant="secondary" size="sm" :href="route('admin.audit')" icon="x" class="h-[30px]">Limpar</x-button>
                    @endif
                </form>
            </div>
        </x-slot:actions>
        <x-admin.audit-table :logs="$logs" />
        <x-slot:footer>
            @if ($logs->hasPages())
                <x-pagination :paginator="$logs" label="registros" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Linhas com faixa vermelha são ações sensíveis. Clique em quem fez para ver só as ações dessa pessoa, ou no <x-icon name="history" class="inline h-3 w-3" /> ao lado do alvo para ver o histórico dele. Passe o mouse no IP para ver o navegador.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
