@props(['step'])
{{--
    Props:
    step: 1 (Escolher), 2 (Revisar) ou 3 (Pagamento)

    Indicador dos 3 passos da compra.

    <x-shop.steps :step="2" />
--}}
<ol {{ $attributes->class('sh-steps mb-4') }} aria-label="Etapas da compra">
    @foreach ([1 => 'Escolher', 2 => 'Revisar', 3 => 'Pagamento'] as $n => $label)
        <li @class(['is-done' => $step > $n, 'is-current' => $step === $n]) @if ($step === $n) aria-current="step" @endif>
            <span class="sh-step-n">{{ $step > $n ? '✓' : $n }}</span><span>{{ $label }}</span>
        </li>
    @endforeach
</ol>
