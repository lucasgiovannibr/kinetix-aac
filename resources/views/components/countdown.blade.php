@props(['until', 'ended' => 'Encerrado'])
{{--
    Props:
    until: quando acaba (Carbon, timestamp do jogo ou texto de data)
    ended: texto depois que acaba (padrão "Encerrado")

    Tempo restante que se atualiza sozinho na página: "3d 4h", "1h 56m", "12m 30s".
    Ao passar o mouse mostra a data e hora do fim. Ao zerar, troca pelo texto de ended.

    <x-countdown :until="$auction->end" />
    <x-countdown :until="$war->expires" ended="Expirado" class="font-bold" />
--}}
@php($date = App\Support\DisplayDate::parse($until))
@if ($date)<time {{ $attributes->merge(['datetime' => $date->toIso8601String(), 'data-countdown-until' => $date->toIso8601String(), 'data-countdown-ended' => $ended, 'data-tooltip' => App\Support\DisplayDate::format($date, 'long-time')]) }}>{{ App\Support\DisplayDate::remaining($date, $ended) }}</time>@else{{ $ended }}@endif
