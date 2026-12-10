@extends('layouts.admin')

@section('title', $code->code)

@php
    $tz = config('app.timezone');
    $maxDay = max(1, $daily->max() ?? 0);
@endphp

@section('header')
    <x-admin.page-header :title="$code->code" :crumbs="['Financeiro' => null, 'Códigos' => route('admin.codes')]" :description="$code->note">
        <x-slot:badges><x-badge :variant="$code->statusVariant()" soft>{{ $code->statusLabel() }}</x-badge></x-slot:badges>
        <x-slot:actions>
            <span id="code-value" class="sr-only">{{ $code->code }}</span>
            <x-button variant="secondary" size="sm" icon="copy" type="button" data-copy="#code-value">Copiar código</x-button>
            @if ($code->status() !== 'expired')
                <form method="POST" action="{{ route('admin.codes.disable', $code) }}" data-confirm="Desativar o código {{ $code->code }}? Quem já resgatou continua com o prêmio.">
                    @csrf
                    <x-button variant="danger" size="sm" icon="ban">Desativar</x-button>
                </form>
            @endif
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="gift">{{ $code->describe() }}</x-admin.meta>
            <x-admin.meta icon="users"><strong>{{ $code->uses }}</strong> de {{ $code->max_uses }} usos</x-admin.meta>
            <x-admin.meta icon="calendar">{{ $code->expires_at ? 'Válido até '.$code->expires_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') : 'Não expira' }}</x-admin.meta>
            <x-admin.meta icon="clock">Criado em {{ $code->created_at->setTimezone($tz)->format('d/m/Y') }} por {{ $code->creator?->name ?? 'comando do servidor' }}</x-admin.meta>
            @if ($code->batch)
                <x-admin.meta icon="layers"><a href="{{ route('admin.codes', ['batch' => $code->batch]) }}" class="rt-link">Lote de {{ $batchSize }} códigos</a></x-admin.meta>
            @endif
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
    <div class="min-w-0 space-y-4">
    <x-admin.card title="Uso" icon="chart-column">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            <x-stat label="Resgates">{{ $code->uses }} de {{ $code->max_uses }}</x-stat>
            <x-stat label="Sobram">{{ max(0, $code->max_uses - $code->uses) }}</x-stat>
            <x-stat label="Último resgate">{{ $redemptions->first() ? Illuminate\Support\Carbon::parse($redemptions->first()->created_at)->locale('pt_BR')->diffForHumans() : '—' }}</x-stat>
        </div>
        <span class="rt-admin-progress mt-3"><span style="width: {{ min(100, round($code->uses / max(1, $code->max_uses) * 100)) }}%"></span></span>
        @if ($daily->count() > 1)
            <p class="mb-1 mt-3 text-[11px] font-semibold text-muted">Resgates por dia</p>
            <div class="rt-admin-daybars" role="img" aria-label="Resgates por dia">
                @foreach ($daily as $day => $total)
                    <span title="{{ Illuminate\Support\Carbon::parse($day)->format('d/m') }}: {{ $total }} {{ $total === 1 ? 'resgate' : 'resgates' }}" style="height: {{ max(4, round($total / $maxDay * 100)) }}%"></span>
                @endforeach
            </div>
        @endif
    </x-admin.card>

    <x-admin.card title="Quem resgatou" icon="check-check" flush>
        @if ($redemptions->isEmpty())
            <x-admin.empty icon="ticket">Ninguém usou este código ainda.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Conta</th><th>Data</th><th>Pedido</th></tr></thead>
                <tbody>
                    @foreach ($redemptions as $r)
                        <tr>
                            <td><a href="{{ route('admin.players.show', $r->account_id) }}" class="rt-link">{{ $accounts[$r->account_id] ?? '#'.$r->account_id }}</a></td>
                            <td class="whitespace-nowrap">{{ Illuminate\Support\Carbon::parse($r->created_at)->setTimezone($tz)->format('d/m/Y H:i') }}</td>
                            <td>
                                @if ($r->shop_order_id)
                                    @can('payments.view')<a href="{{ route('admin.payments.show', $r->shop_order_id) }}" class="rt-link">#{{ $r->shop_order_id }}</a>@else#{{ $r->shop_order_id }}@endcan
                                @else — @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
    </div>

    <x-admin.card title="Editar" icon="pencil" class="self-start">
        <form method="POST" action="{{ route('admin.codes.update', $code) }}" class="space-y-3">
            @csrf
            <x-field name="max_uses" type="number" label="Usos no total" :value="$code->max_uses" :min="max(1, $code->uses)" max="100000" mark="required" required
                :hint="$code->uses ? 'Já foi usado '.$code->uses.' '.($code->uses === 1 ? 'vez' : 'vezes').'; não dá para pôr menos que isso.' : 'Contas diferentes.'" />
            <x-field name="expires_at" type="date" label="Válido até" :value="$code->expires_at?->setTimezone($tz)->format('Y-m-d')" mark="optional"
                hint="Vazio = não expira. Uma data futura reativa um código desativado." />
            <x-field name="note" label="Anotação" :value="$code->note" maxlength="255" mark="optional" />
            <p class="text-[11px] text-muted">O prêmio ({{ $code->describe() }}) não muda: crie outro código para um prêmio diferente.</p>
            <x-button variant="success" icon="save" block>Salvar</x-button>
        </form>
    </x-admin.card>
    </div>
@endsection
