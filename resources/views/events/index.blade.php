@extends('layouts.app')

@section('title', 'Calendário de Eventos')

@php
    $types = \App\Support\EventCalendar::TYPES;
    $monthName = $month->locale('pt_BR')->translatedFormat('F Y');
@endphp

@section('content')
    <x-panel title="Calendário de Eventos" icon="calendar">
        <x-slot:heading>
            <span class="flex items-center gap-1">
                <a href="{{ route('events', ['month' => $prev]) }}" class="ev-nav" aria-label="Mês anterior"><x-icon name="chevron-left" class="w-3.5 h-3.5" /></a>
                <span class="min-w-[120px] text-center">{{ $monthName }}</span>
                <a href="{{ route('events', ['month' => $next]) }}" class="ev-nav" aria-label="Próximo mês"><x-icon name="chevron-right" class="w-3.5 h-3.5" /></a>
            </span>
        </x-slot:heading>
        <x-slot:actions>
            <span class="hidden sm:inline font-[family-name:var(--font-medieval)] text-[10px] text-[#f0e6d2]/80">{{ now()->format('m/d/Y, h:i A') }}</span>
        </x-slot:actions>

        <div class="overflow-x-auto">
            <table class="ev-table">
                <thead>
                    <tr>@foreach (['Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb', 'Dom'] as $i => $d)<th class="{{ $i >= 5 ? 'is-weekend' : '' }}">{{ $d }}</th>@endforeach</tr>
                </thead>
                <tbody>
                    @foreach ($weeks as $week)
                        <tr>
                            @foreach ($week as $day)
                                <td @class(['is-out' => ! $day['inMonth'], 'is-today' => $day['date']->isToday()])>
                                    <span @class(['ev-day', 'is-weekend' => $day['date']->dayOfWeekIso >= 6])>{{ $day['date']->day }}</span>
                                    @foreach ($day['events'] as $e)
                                        <span class="ev-item ev-{{ $e['type'] }}" title="{{ $e['name'] }}{{ $e['description'] ? ' — '.$e['description'] : '' }}">{{ $e['edge'] ? '*' : '' }}{{ $e['name'] }}</span>
                                    @endforeach
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="mt-2 text-[10px] text-[var(--text-muted)]">* Evento inicia/termina no server save deste dia.</p>
    </x-panel>

    <x-panel title="Tipos de Evento">
        <div class="flex flex-wrap gap-x-5 gap-y-2">
            @foreach ($types as $key => $label)
                <span class="flex items-center gap-1.5 text-[11px] text-[var(--text-muted)]"><span class="ev-swatch ev-{{ $key }}"></span>{{ $label }}</span>
            @endforeach
        </div>
    </x-panel>
@endsection
