@extends('layouts.app')

@section('title', 'Estatísticas de Kills')

@php
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
@endphp

@section('content')
    <x-panel title="Estatísticas de Kills" icon="skull">
        <div class="max-w-xs">
            <label class="block text-xs text-[var(--text-muted)] mb-1">Mundo</label>
            <x-select disabled title="O servidor tem um único mundo"><option>{{ config('ot.client.world_name') }}</option></x-select>
        </div>
        <p class="mt-2 text-[10px] text-[var(--text-muted)]">Jogadores mortos por criaturas nas últimas 24 horas e nos últimos 7 dias.</p>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        @if ($totalWeek === 0)
            <p class="py-6 text-center text-xs text-[var(--text-muted)]">Nenhuma morte nos últimos 7 dias.</p>
        @else
            <x-table scroll>
                    <thead>
                        <tr>
                            <th>Raça</th>
                            <th class="text-center border-l border-[var(--box-inner-border)]">Último Dia</th>
                            <th class="text-center border-l border-[var(--box-inner-border)]">Última Semana</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($players)
                            <tr class="border-b border-[var(--box-inner-border)] bg-[var(--box-inner-bg)]/30 font-semibold">
                                <td>Jogadores</td>
                                <td class="text-center border-l border-[var(--box-inner-border)]">{{ $n($players->day) }}</td>
                                <td class="text-center border-l border-[var(--box-inner-border)]">{{ $n($players->week) }}</td>
                            </tr>
                        @endif
                        @foreach ($creatures as $i => $c)
                            <tr @class(['border-b border-[var(--box-inner-border)] hover:bg-[var(--hover-bg)]', 'bg-[var(--box-inner-bg)]/30' => $i % 2 === 1])>
                                <td>{{ $c->race }}</td>
                                <td class="text-center border-l border-[var(--box-inner-border)]">{{ $n($c->day) }}</td>
                                <td class="text-center border-l border-[var(--box-inner-border)]">{{ $n($c->week) }}</td>
                            </tr>
                        @endforeach
                        <tr class="bg-[var(--box-inner-bg)] font-bold">
                            <td>Total</td>
                            <td class="text-center border-l border-[var(--box-inner-border)]">{{ $n($totalDay) }}</td>
                            <td class="text-center border-l border-[var(--box-inner-border)]">{{ $n($totalWeek) }}</td>
                        </tr>
                    </tbody>
                </x-table>
        @endif
    </div></div>

    <x-panel title="Legenda" icon="book-open">
        <p class="text-[11px]"><strong>Último Dia / Última Semana:</strong> quantos jogadores morreram para esta criatura no período. A linha <strong>Jogadores</strong> conta as mortes em que o golpe final foi de outro jogador.</p>
    </x-panel>
@endsection
