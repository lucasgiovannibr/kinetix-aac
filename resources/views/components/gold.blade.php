@props(['value', 'compact' => false, 'empty' => '—'])
{{--
    Props:
    value: quantidade de gold
    compact: curto ("1,2 mi gold"), com o valor exato na dica
    empty: texto quando value é null (padrão "—")

    Valor em gold do jogo (o par do <x-coin> para dinheiro de dentro do jogo).

    <x-gold :value="$balance" />
    <x-gold :value="$gold['total']" compact />
--}}
@if ($value === null){{ $empty }}@else<span {{ $attributes->class('rt-gold') }}><x-number :value="$value" :compact="$compact" /> gold</span>@endif
