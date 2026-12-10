@extends('layouts.admin')

@section('title', 'Códigos de resgate')

@php
    $tz = config('app.timezone');
    $format = old('format', 'random');
@endphp

@section('header')
    <x-admin.page-header title="Códigos de resgate" :crumbs="['Financeiro' => null]" description="Códigos que dão dias de VIP e/ou coins. O jogador usa em Minha conta › Game Code.">
        <x-slot:actions>
            <x-button variant="secondary" size="sm" icon="download" :href="route('admin.codes.export', array_filter(['batch' => $batch]))">{{ $batch ? 'Exportar este lote' : 'Exportar CSV' }}</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-admin.kpi label="Códigos ativos" icon="ticket" :href="route('admin.codes', ['status' => 'active'])" hint="Ainda podem ser usados"><x-number :value="$stats['active']" /></x-admin.kpi>
        <x-admin.kpi label="Vencem em 7 dias" icon="calendar-clock" hint="Ativos com validade perto do fim" :alert="$stats['expiringSoon'] > 0"><x-number :value="$stats['expiringSoon']" /></x-admin.kpi>
        <x-admin.kpi label="Resgates no mês" icon="check-check" :hint="App\Support\DisplayNumber::format($stats['redemptions']).' desde o início'"><x-number :value="$stats['monthRedemptions']" /></x-admin.kpi>
        <x-admin.kpi label="Prêmios dados no mês" icon="gift" :hint="App\Support\DisplayNumber::format($stats['monthVipDays']).' dias de VIP'">
            <x-coin :size="20" /><x-number :value="$stats['monthCoins']" />
        </x-admin.kpi>
    </div>

    @if ($created)
        <x-alert type="success" icon="ticket" title="Anote os códigos criados">
            <ul class="mt-1 grid grid-cols-1 gap-1 font-mono sm:grid-cols-2 lg:grid-cols-3" id="created-codes">
                @foreach ($created as $c)<li>{{ $c }}</li>@endforeach
            </ul>
            <div class="mt-2 flex flex-wrap gap-2">
                <x-button variant="secondary" size="sm" icon="copy" type="button" data-copy="#created-codes">Copiar todos</x-button>
                @if ($createdBatch)
                    <x-button variant="secondary" size="sm" icon="download" :href="route('admin.codes.export', ['batch' => $createdBatch])">Baixar planilha do lote</x-button>
                @endif
            </div>
        </x-alert>
    @endif

    @if ($batch)
        <x-alert type="info" icon="layers">
            Mostrando só um lote de {{ $codes->total() }} códigos criados juntos. <a href="{{ route('admin.codes') }}" class="rt-link">Ver todos os códigos</a>
        </x-alert>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card flush class="min-w-0">
            <x-slot:actions>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.codes', array_filter(['search' => $search, 'batch' => $batch]))" :active="$filter === ''">Todos</x-admin.chip>
                    @foreach ($filters as $key => $label)
                        <x-admin.chip :href="route('admin.codes', array_filter(['status' => $key, 'search' => $search, 'batch' => $batch]))" :active="$filter === $key">{{ $label }}</x-admin.chip>
                    @endforeach
                </div>
                <x-admin.search :action="route('admin.codes')" :value="$search" placeholder="Código ou anotação" :keep="['status' => $filter, 'batch' => $batch]" />
            </x-slot:actions>

            @if ($codes->isEmpty())
                <x-admin.empty icon="ticket">Nenhum código encontrado.</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead><tr><th>Código</th><th>Prêmio</th><th>Usos</th><th>Validade</th><th>Situação</th></tr></thead>
                    <tbody>
                        @foreach ($codes as $code)
                            @php($daysLeft = $code->expires_at && $code->expires_at->isFuture() ? (int) ceil(now()->diffInDays($code->expires_at)) : null)
                            <tr data-href="{{ route('admin.codes.show', $code) }}" class="cursor-pointer">
                                <td>
                                    <x-copy :value="$code->code" label="Copiar código"><a href="{{ route('admin.codes.show', $code) }}" class="rt-link font-mono font-semibold">{{ $code->code }}</a></x-copy>
                                    <span class="block text-[10px] text-muted">
                                        @if ($code->note){{ $code->note }} · @endif
                                        {{ $code->creator?->name ?? 'Comando' }}, <x-date :value="$code->created_at" format="date" />
                                        @if ($code->batch && ! $batch)
                                            · <a href="{{ route('admin.codes', ['batch' => $code->batch]) }}" class="rt-link">lote de {{ $batchSizes[$code->batch] ?? '?' }}</a>
                                        @endif
                                    </span>
                                </td>
                                <td>{{ $code->describe() }}</td>
                                <td class="min-w-28">
                                    <span class="text-xs"><x-number :value="$code->uses" /> / <x-number :value="$code->max_uses" /></span>
                                    <x-progress :value="$code->uses" :max="max(1, $code->max_uses)" class="mt-0.5" />
                                </td>
                                <td @class(['whitespace-nowrap', 'font-semibold text-danger' => $daysLeft !== null && $daysLeft <= 7 && $code->status() === 'active'])>
                                    {{ $code->expires_at?->setTimezone($tz)->format('d/m/Y') ?? 'Não expira' }}
                                    @if ($daysLeft !== null && $code->status() === 'active')
                                        <span class="block text-[10px] font-normal text-muted">{{ $daysLeft <= 1 ? 'vence hoje ou amanhã' : "faltam {$daysLeft} dias" }}</span>
                                    @endif
                                </td>
                                <td><x-badge :variant="$code->statusVariant()" soft>{{ $code->statusLabel() }}</x-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            @if ($codes->hasPages())
                <x-slot:footer><x-pagination :paginator="$codes" label="códigos" /></x-slot:footer>
            @endif
        </x-admin.card>

        <x-admin.card title="Criar códigos" icon="plus" class="self-start">
            <form method="POST" action="{{ route('admin.codes.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <x-field name="vip_days" type="number" label="Dias de VIP" value="0" min="0" max="3650" />
                    <x-field name="coins" type="number" label="Coins" value="0" min="0" max="1000000" />
                </div>

                <div>
                    <x-form.label>Formato do código</x-form.label>
                    <div class="space-y-1.5">
                        <x-radio name="format" value="random" :checked="$format === 'random'" hint="Ex.: 7K2P-QW9M-HX4T">Aleatório</x-radio>
                        <x-radio name="format" value="prefix" :checked="$format === 'prefix'" hint="Ex.: NATAL-7K2P-QW9M. Bom para lotes de evento.">Aleatório com prefixo</x-radio>
                        <x-radio name="format" value="custom" :checked="$format === 'custom'" hint="Ex.: BEMVINDO2026. Um código só, com vários usos.">Personalizado</x-radio>
                    </div>
                    <x-form.error name="format" />
                </div>
                <div data-show-if="format=prefix">
                    <x-field name="prefix" label="Prefixo" maxlength="10" placeholder="NATAL" hint="2 a 10 letras ou números." />
                </div>
                <div data-show-if="format=custom">
                    <x-field name="custom_code" label="Código" maxlength="32" placeholder="BEMVINDO2026" class="font-mono uppercase" hint="O jogador pode digitar com ou sem hífens, em maiúsculas ou minúsculas." />
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <x-field name="count" type="number" label="Quantos códigos" :value="old('count', 1)" min="1" max="100" mark="required" required />
                    <x-field name="max_uses" type="number" label="Usos por código" :value="old('max_uses', 1)" min="1" max="100000" mark="required" required hint="Contas diferentes." />
                </div>
                <x-field name="expires_at" type="date" label="Válido até" mark="optional" hint="Vazio = não expira." />
                <x-field name="note" label="Anotação" maxlength="255" mark="optional" hint="Só a equipe vê. Ex.: sorteio do Discord." />
                <x-button variant="success" icon="plus" block>Criar</x-button>
            </form>
        </x-admin.card>
    </div>
@endsection
