@props(['items'])
{{--
    Lista "Precisa de atenção" do painel: cada linha é algo parado esperando a equipe, com contador e link.
    Linhas com contador zero aparecem como resolvidas.

    Props:
    items: [['label', 'icon', 'count', 'href', 'variant' (danger|warning|info)]]

    <x-admin.attention :items="[['label' => 'Tickets esperando', 'icon' => 'life-buoy', 'count' => 3, 'href' => route('admin.tickets'), 'variant' => 'warning']]" />
--}}
<ul {{ $attributes->class('rt-admin-attention') }}>
    @foreach ($items as $item)
        <li>
            <a href="{{ $item['href'] }}" @class(['rt-admin-attention-row', 'is-clear' => $item['count'] === 0])>
                <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />
                <span class="flex-1">{{ $item['label'] }}</span>
                @if ($item['count'] > 0)
                    <x-badge :variant="$item['variant']">{{ number_format($item['count'], 0, ',', '.') }}</x-badge>
                @else
                    <x-icon name="check" class="h-4 w-4 text-success" aria-label="Nada pendente" />
                @endif
            </a>
        </li>
    @endforeach
</ul>
