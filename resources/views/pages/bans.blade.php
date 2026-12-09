@extends('layouts.app')

@section('title', 'Banimentos')

@php
    $fmt = fn ($ts) => \Illuminate\Support\Carbon::createFromTimestamp($ts)->setTimezone(config('app.timezone'))->locale('pt_BR')->translatedFormat('j \d\e M. \d\e Y, H:i');
@endphp

@section('content')
    <x-panel title="Banimentos" icon="shield">
        <div class="max-w-xs">
            <label class="block text-xs text-[var(--text-muted)] mb-1">Mundo</label>
            <x-select disabled title="O servidor tem um único mundo"><option>{{ config('ot.client.world_name') }}</option></x-select>
        </div>
        <p class="mt-3 text-xs">Total de bans ativos: <strong>{{ number_format($total, 0, ',', '.') }}</strong></p>
        <p class="text-[10px] text-[var(--text-muted)]">Última atualização: {{ $updated->format('d/m/Y, H:i:s') }}</p>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        @if ($bans->isEmpty())
            <p class="py-6 text-center text-xs text-[var(--text-muted)]">Nenhum banimento ativo.</p>
        @else
            <x-table scroll>
                    <thead>
                        <tr>
                            <th>Personagem</th>
                            <th>Motivo</th>
                            <th class="whitespace-nowrap">Banido</th>
                            <th class="whitespace-nowrap">Expira</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($bans as $i => $b)
                            <tr>
                                <td>@if ($b->name)<a href="{{ route('characters', ['name' => $b->name]) }}" class="rt-link">{{ $b->name }}</a>@else <span class="text-[var(--text-muted)]">—</span>@endif</td>
                                <td>{{ $b->reason }}</td>
                                <td class="whitespace-nowrap">{{ $fmt($b->banned_at) }}</td>
                                <td class="whitespace-nowrap">{!! $b->permanent ? '<span class="font-semibold text-[var(--color-danger)]">Permanente</span>' : e($fmt($b->expires_at)) !!}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
        @endif
        <x-pagination :paginator="$bans" label="banimentos" />
    </div></div>
@endsection
