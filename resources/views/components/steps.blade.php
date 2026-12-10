@props(['steps', 'current' => null, 'label' => 'Etapas'])
{{--
    Props:
    steps: lista de etapas; cada uma é o texto ou ['label' => ..., 'hint' => linha menor, 'icon' => ícone, 'state' => done|current|failed|pending]
    current: número da etapa atual (1 = primeira); as anteriores ficam concluídas. Sem current, vale o state de cada uma.
    label: nome da lista para leitor de tela

    Indicador de etapas em linha (bolinha + rótulo, ligadas por um traço que fica verde ao concluir).

    <x-steps :steps="['Escolher', 'Revisar', 'Pagamento']" :current="2" label="Etapas da compra" />
    <x-steps :steps="[['label' => 'Pedido criado', 'icon' => 'shopping-cart', 'state' => 'done', 'hint' => '10/12 14:00'], ['label' => 'Pagamento', 'state' => 'failed']]" />
--}}
<ol {{ $attributes->class('rt-steps') }} aria-label="{{ $label }}">
    @foreach (array_values($steps) as $i => $step)
        @php
            $step = is_array($step) ? $step : ['label' => $step];
            $n = $i + 1;
            $state = $current !== null ? ($n < $current ? 'done' : ($n === (int) $current ? 'current' : 'pending')) : ($step['state'] ?? 'pending');
            $icon = $step['icon'] ?? match ($state) { 'done' => 'check', 'failed' => 'x', default => null };
        @endphp
        <li class="rt-step is-{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
            <span class="rt-step-dot">@if ($icon)<x-icon :name="$icon" class="h-3.5 w-3.5" />@else{{ $n }}@endif</span>
            <span class="rt-step-label">{{ $step['label'] }}@if ($state === 'done')<span class="sr-only"> (concluída)</span>@elseif ($state === 'failed')<span class="sr-only"> (falhou)</span>@endif</span>
            @if (! empty($step['hint']))<span class="rt-step-hint">{{ $step['hint'] }}</span>@endif
        </li>
    @endforeach
</ol>
