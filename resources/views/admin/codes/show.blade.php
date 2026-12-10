@extends('layouts.admin')

@section('title', $code->code)

@section('header')
    <x-admin.page-header :title="$code->code" :crumbs="['Financeiro' => null, 'Códigos' => route('admin.codes')]" :description="$code->note">
        <x-slot:badges><x-badge :variant="$code->statusVariant()" soft>{{ $code->statusLabel() }}</x-badge></x-slot:badges>
        <x-slot:actions>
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
            <x-admin.meta icon="clock">Criado em {{ $code->created_at->setTimezone(config('app.timezone'))->format('d/m/Y') }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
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
                            <td class="whitespace-nowrap">{{ Illuminate\Support\Carbon::parse($r->created_at)->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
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
@endsection
