@extends('layouts.app')

@section('title', 'Calendário de Eventos')

@php
    $types = \App\Support\EventCalendar::TYPES;
    $monthName = $month->locale('pt_BR')->translatedFormat('F Y');
@endphp

@section('content')
    @if ($upcoming->isNotEmpty())
        <x-panel title="Próximos eventos" icon="calendar-clock">
            <ul class="divide-y divide-line">
                @foreach ($upcoming as $event)
                    <li class="flex flex-wrap items-start justify-between gap-x-4 gap-y-1 py-2 first:pt-0 last:pb-0">
                        <div class="min-w-0 flex-1 basis-56">
                            <p class="flex flex-wrap items-center gap-1.5 font-semibold">
                                <span class="ev-swatch ev-{{ $event->type }}" data-tooltip="{{ $event->typeLabel() }}"></span>{{ $event->title }}
                                @if ($event->worldLabel())<x-badge soft>{{ $event->worldLabel() }}</x-badge>@endif
                            </p>
                            @if ($event->description)<p class="text-[11px] text-muted">{{ $event->description }}</p>@endif
                        </div>
                        <div class="text-[11px] sm:text-right">
                            @if ($event->state() === 'active')
                                <x-badge :variant="$event->isMaintenance() ? 'warning' : 'success'" soft>{{ $event->isMaintenance() ? 'Em andamento' : 'Acontecendo agora' }}</x-badge>
                                <span class="block text-muted">{{ $event->isMaintenance() ? 'Volta prevista em' : 'Termina em' }} <x-countdown :until="$event->ends_at" /></span>
                            @else
                                <span class="block font-semibold">Começa em <x-countdown :until="$event->starts_at" ended="instantes" /></span>
                            @endif
                            <span class="block text-muted"><x-date :value="$event->starts_at" /> até <x-date :value="$event->ends_at" /></span>
                        </div>
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif

    <x-panel title="Calendário de Eventos" icon="calendar">
        <x-slot:heading>
            <span class="flex items-center gap-1">
                <a href="{{ route('events', ['month' => $prev]) }}" class="ev-nav" aria-label="Mês anterior"><x-icon name="chevron-left" class="w-3.5 h-3.5" /></a>
                <span class="min-w-[120px] text-center">{{ $monthName }}</span>
                <a href="{{ route('events', ['month' => $next]) }}" class="ev-nav" aria-label="Próximo mês"><x-icon name="chevron-right" class="w-3.5 h-3.5" /></a>
            </span>
        </x-slot:heading>
        <x-slot:actions>
            <span class="hidden sm:inline font-[family-name:var(--font-medieval)] text-[10px] text-on-dark/80"><x-date :value="now()" format="m/d/Y, h:i A" /></span>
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
        <p class="mt-2 text-[10px] text-muted">* Evento inicia/termina no server save deste dia. Os que têm hora marcada começam no horário mostrado (fuso do servidor).</p>
    </x-panel>

    <x-panel title="Tipos de Evento">
        <div class="flex flex-wrap gap-x-5 gap-y-2">
            @foreach ($types as $key => $label)
                <span class="flex items-center gap-1.5 text-[11px] text-muted"><span class="ev-swatch ev-{{ $key }}"></span>{{ $label }}</span>
            @endforeach
        </div>
    </x-panel>
@endsection
