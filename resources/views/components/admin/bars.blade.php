@props(['bars', 'label', 'unit' => '', 'from' => null, 'to' => null])
{{--
    Gráfico de barras simples (uma barra por hora/dia). Barra com valor null = sem dado, desenhada clara.
    Passar o mouse mostra o rótulo e o valor.

    Props:
      bars:  list<array{label: string, value: ?int}>
      label: descrição para leitores de tela (ex.: "Pico de online por hora")
      unit:  texto depois do número no balão (ex.: "online")
      from/to: legendas nas pontas, abaixo do gráfico (opcional)

    Exemplo:
      <x-admin.bars :bars="[['label' => '10h', 'value' => 12], ['label' => '11h', 'value' => null]]" label="Online por hora" unit="online" from="10h" to="11h" />
--}}
@php($peak = max(0, ...array_map(fn ($b) => (int) $b['value'], $bars)))
@php($max = max(1, $peak))
<div {{ $attributes }}>
    <div class="rt-admin-daybars h-24" role="img" aria-label="{{ $label }}">
        @foreach ($bars as $bar)
            <span title="{{ $bar['label'] }}: {{ $bar['value'] === null ? 'sem dados' : number_format($bar['value'], 0, ',', '.').($unit ? ' '.$unit : '') }}"
                style="height: {{ $bar['value'] ? max(4, round($bar['value'] / $max * 100)) : 4 }}%" @class(['is-empty' => ! $bar['value']])></span>
        @endforeach
    </div>
    @if ($from || $to)
        <p class="mt-1 flex justify-between text-[10px] text-muted"><span>{{ $from }}</span><span>Máximo: {{ number_format($peak, 0, ',', '.') }}</span><span>{{ $to }}</span></p>
    @endif
</div>
