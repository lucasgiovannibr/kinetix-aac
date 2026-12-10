@props(['value', 'decimals' => 0, 'compact' => false])
{{--
    Props:
    value: o número (int, float ou texto numérico; vazio vira 0)
    decimals: casas decimais (padrão 0)
    compact: curto para números grandes ("1,2 mi"), com o valor exato na dica ao passar o mouse

    Número no formato do site (1.234.567). Sem atributos sai só o texto; com class/compact sai num <span>.
    Dentro de atributo HTML ou texto montado em PHP, use App\Support\DisplayNumber::format($v).

    <x-number :value="$player->level" />
    <x-number :value="$percent" :decimals="1" />%
    <x-number :value="$gold['total']" compact class="font-bold" />
--}}
@php($text = $compact ? App\Support\DisplayNumber::compact($value) : App\Support\DisplayNumber::format($value, $decimals))
@if ($compact || $attributes->isNotEmpty())<span {{ $attributes->merge(['data-tooltip' => $compact && $text !== App\Support\DisplayNumber::format($value) ? App\Support\DisplayNumber::format($value) : null]) }}>{{ $text }}</span>@else{{ $text }}@endif
