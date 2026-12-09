<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Calendário de eventos do site. Fontes:
 *  - events.json do Canary (OT_EVENTS_JSON), o mesmo que o client mostra;
 *  - eventos recorrentes de config('ot.events.recurring') (Castle, bosses globais…), que o Canary agenda por Lua.
 */
class EventCalendar
{
    /** Tipos de evento (legenda), na ordem do original. */
    public const TYPES = [
        'special' => 'Special',
        'seasonal' => 'Seasonal',
        'bonus' => 'Bonus',
        'global' => 'Global',
        'boss' => 'Boss',
        'pvp' => 'PvP/Castle',
    ];

    /**
     * Semanas (segunda a domingo) que cobrem o mês, cada dia com seus eventos.
     *
     * @return array<int, array<int, array{date: Carbon, inMonth: bool, events: array}>>
     */
    public static function month(Carbon $month): array
    {
        $first = $month->copy()->startOfMonth();
        $start = $first->copy()->startOfWeek(Carbon::MONDAY);
        $end = $first->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        // Sempre 6 semanas, como no original.
        while ($start->diffInDays($end) < 41) {
            $end->addWeek();
        }

        $events = static::fromJson()->concat(static::recurring($start, $end))
            ->sortBy([['type', 'asc'], ['name', 'asc']]);

        $weeks = [];
        $i = 0;
        for ($day = $start->copy(); $day <= $end; $day->addDay(), $i++) {
            $items = [];
            foreach ($events as $e) {
                if ($day->between($e->start->copy()->startOfDay(), $e->end->copy()->endOfDay())) {
                    $edge = $e->start->isSameDay($e->end) ? false : ($day->isSameDay($e->start) || $day->isSameDay($e->end));
                    $items[] = ['name' => $e->name, 'description' => $e->description, 'type' => $e->type, 'edge' => $edge];
                }
            }
            $weeks[intdiv($i, 7)][] = [
                'date' => $day->copy(), 'inMonth' => $day->month === $month->month, 'events' => $items,
            ];
        }

        return $weeks;
    }

    /** Eventos do events.json do Canary. */
    private static function fromJson(): Collection
    {
        $path = config('ot.client.events_json');
        if (! $path || ! is_file($path)) {
            return collect();
        }

        $json = json_decode((string) file_get_contents($path), true);

        return collect($json['events'] ?? [])->map(function (array $e) {
            $start = static::parseDate($e['startdate'] ?? null);
            $end = static::parseDate($e['enddate'] ?? null) ?? $start;
            if (! $start) {
                return null;
            }
            $details = $e['details'] ?? [];
            $type = $details['category'] ?? match (true) {
                (bool) ($details['isseasonal'] ?? false) => 'seasonal',
                (bool) ($details['specialevent'] ?? false) => 'special',
                default => 'bonus',
            };

            return (object) [
                'name' => (string) ($e['name'] ?? ''),
                'description' => (string) ($e['description'] ?? ''),
                'type' => isset(self::TYPES[$type]) ? $type : 'bonus',
                'start' => $start,
                'end' => $end,
            ];
        })->filter()->values();
    }

    /** Eventos que se repetem (dias da semana ou a cada N dias a partir de uma data). */
    private static function recurring(Carbon $from, Carbon $to): Collection
    {
        $out = collect();
        foreach ((array) config('ot.events.recurring', []) as $r) {
            $type = isset(self::TYPES[$r['type'] ?? '']) ? $r['type'] : 'global';
            $anchor = isset($r['from']) ? Carbon::parse($r['from'])->startOfDay() : null;
            for ($day = $from->copy()->startOfDay(); $day <= $to; $day->addDay()) {
                $hit = isset($r['weekdays'])
                    ? in_array($day->dayOfWeekIso, (array) $r['weekdays'], true)
                    : ($anchor && isset($r['every_days']) && $day >= $anchor && $anchor->diffInDays($day) % (int) $r['every_days'] === 0);
                if ($hit) {
                    $out->push((object) ['name' => $r['name'], 'description' => $r['description'] ?? '', 'type' => $type, 'start' => $day->copy(), 'end' => $day->copy()]);
                }
            }
        }

        return $out;
    }

    /** Datas do events.json vêm como m/d/Y (ou Y-m-d). */
    public static function parseDate(?string $value): ?Carbon
    {
        if (! $value) {
            return null;
        }
        foreach (['m/d/Y', 'Y-m-d'] as $format) {
            try {
                $date = Carbon::createFromFormat('!'.$format, $value);
                if ($date && $date->format($format) === $value) {
                    return $date;
                }
            } catch (Throwable) {
                // tenta o próximo formato
            }
        }

        return null;
    }
}
