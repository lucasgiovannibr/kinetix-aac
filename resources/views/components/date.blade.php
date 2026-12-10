@props(['value', 'format' => 'datetime', 'empty' => '', 'hint' => true])
{{--
    Props:
    value: Carbon/DateTime, timestamp do jogo (int, ex.: $auction->end_at) ou texto de data; null mostra $empty
    format: datetime (10/12/2026 14:30, padrão) | date (10/12/2026) | day (10/12) | time (14:30)
            | long (10 de dez. de 2026) | long-time (10 de dez. de 2026, 14:30) | month (dezembro de 2026)
            | relative (há 3 horas) | ou um formato do PHP
    empty: texto quando não há data (padrão: nada; ex.: empty="—")
    hint: dica ao passar o mouse ("há 3 horas" ou, no relative, a data completa); :hint="false" desliga

    Data do site: sempre no fuso do servidor e em português, dentro de <time datetime="...">.
    Use SEMPRE este componente em vez de ->format('d/m/Y H:i') / diffForHumans() nas views.

    <x-date :value="$ticket->created_at" />
    <x-date :value="$order->paid_at" format="date" empty="—" />
    <x-date :value="$auction->end_at" format="relative" />
--}}
@php($date = App\Support\DisplayDate::parse($value))
@if ($date)<time {{ $attributes->merge(['datetime' => $date->toIso8601String(), 'data-tooltip' => $hint ? App\Support\DisplayDate::hint($date, $format) : null]) }}>{{ App\Support\DisplayDate::format($date, $format) }}</time>@else{{ $empty }}@endif
