@extends('layouts.app')

@section('title', 'Últimas Mortes')

@php
    $who = fn ($name, $isPlayer) => $isPlayer
        ? '<a href="'.e(route('characters', ['name' => $name])).'" class="rt-link">'.e($name).'</a>'
        : e($name);
@endphp

@section('content')
    <x-panel title="Últimas Mortes" icon="skull">
        <form method="GET" action="{{ route('deaths') }}" data-autosubmit class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label for="guild" class="block text-xs text-[var(--text-muted)] mb-1">Guilda</label>
                <x-select id="guild" name="guild">
                    <option value="0">Todas as Guildas</option>
                    @foreach ($guilds as $id => $name)<option value="{{ $id }}" @selected($guild === $id)>{{ $name }}</option>@endforeach
                </x-select>
            </div>
            <div>
                <label for="level" class="block text-xs text-[var(--text-muted)] mb-1">Nível Mínimo</label>
                <input id="level" name="level" type="number" min="0" value="{{ $minLevel ?: '' }}" placeholder="0" class="rt-control">
            </div>
            <div>
                <label for="type" class="block text-xs text-[var(--text-muted)] mb-1">Tipo de Morte</label>
                <x-select id="type" name="type">
                    <option value="">Todas as Mortes</option>
                    <option value="pvp" @selected($type === 'pvp')>Apenas Mortes PvP</option>
                    <option value="pve" @selected($type === 'pve')>Apenas Mortes PvE</option>
                </x-select>
            </div>
        </form>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        @if ($deaths->isEmpty())
            <p class="py-6 text-center text-xs text-[var(--text-muted)]">Nenhuma morte encontrada.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-xs">
                    <thead>
                        <tr class="bg-[var(--box-inner-bg)] border-b border-[var(--box-inner-border)]">
                            <th class="py-1.5 px-2 text-left whitespace-nowrap">Hora</th>
                            <th class="py-1.5 px-2 text-left">Mundo</th>
                            <th class="py-1.5 px-2 text-left">Informação da Morte</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($deaths as $i => $d)
                            <tr @class(['border-b border-[var(--box-inner-border)] hover:bg-[var(--hover-bg)]', 'bg-[var(--box-inner-bg)]/30' => $i % 2 === 0])>
                                <td class="py-1 px-2 whitespace-nowrap text-[var(--text-muted)]">{{ \Illuminate\Support\Carbon::createFromTimestamp($d->time)->setTimezone(config('app.timezone'))->locale('pt_BR')->translatedFormat('j M Y, H:i:s') }}</td>
                                <td class="py-1 px-2 text-[var(--text-muted)]">{{ config('ot.client.world_name') }}</td>
                                <td class="py-1 px-2">
                                    {!! $who($d->name, true) !!} morreu no level {{ $d->level }} por {!! $who($d->killed_by, $d->is_player) !!}@if ($d->mostdamage_by && $d->mostdamage_by !== $d->killed_by) (maior dano por {!! $who($d->mostdamage_by, $d->mostdamage_is_player) !!})@endif.
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <x-pagination :paginator="$deaths" label="mortes" />
    </div></div>
@endsection
