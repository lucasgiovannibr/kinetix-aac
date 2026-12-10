@props(['value', 'max' => 100, 'variant' => 'primary', 'label' => null, 'size' => 'sm'])
{{--
    Props:
    value: quanto já foi (ex.: 37 de 100, ou usos de um código)
    max: total (padrão 100, ou seja, value já em %)
    variant: primary (azul) | success | danger | warning | gold
    label: texto para leitor de tela e dica ao passar o mouse (ex.: "37% do período")
    size: sm (6px) | md (10px)

    Barra de progresso.

    <x-progress :value="$poll->progress()" label="{{ $poll->progress() }}% do período" />
    <x-progress :value="$code->uses" :max="$code->max_uses" variant="gold" />
    <x-progress :value="$pct" size="md" variant="success" />
--}}
@php($percent = $max > 0 ? max(0, min(100, round($value / $max * 100, 1))) : 0)
<span role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" @if ($label) aria-label="{{ $label }}" data-tooltip="{{ $label }}" @endif
    {{ $attributes->class(['rt-progress', 'rt-progress-'.$variant => $variant !== 'primary', 'rt-progress-md' => $size === 'md']) }}><span style="width: {{ $percent }}%"></span></span>
