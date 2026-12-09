@props(['title', 'items' => [], 'icon' => 'shirt', 'empty' => 'Nenhum.'])
{{--
    Props:
    title: rótulo do bloco (ex.: Outfits); o total sai ao lado
    items: lista de nomes, ou de ['name' => ..., 'addons' => 0..3] para outfits
    icon: ícone do Lucide mostrado em cada quadrado (no lugar do desenho)
    empty: texto quando a lista está vazia

    Grade de cosméticos da aba Cosméticos do Char Bazaar: um quadrado por outfit, montaria ou familiar.

    <x-bazaar.cosmetics title="Outfits" :items="[['name' => 'Citizen', 'addons' => 3], ['name' => 'Hunter', 'addons' => 1]]" />
    <x-bazaar.cosmetics title="Montarias" icon="footprints" :items="['Widow Queen', 'Racing Bird']" empty="Nenhuma." />
--}}
<section {{ $attributes->class('bz-stats') }}>
    <h3 class="bz-cosmetics-title">{{ $title }}: {{ number_format(count($items), 0, ',', '.') }}</h3>
    @if ($items)
        <ul class="bz-cosmetics">
            @foreach ($items as $item)
                @php $item = is_array($item) ? $item : ['name' => $item]; @endphp
                <li class="bz-cosmetic" title="{{ $item['name'] }}">
                    <x-icon :name="$icon" class="w-5 h-5 text-muted" />
                    <span>{{ $item['name'] }}</span>
                    @if (($item['addons'] ?? 0) > 0)
                        <x-badge :variant="$item['addons'] === 3 ? 'gold' : 'neutral'" soft>{{ $item['addons'] === 3 ? 'Addons 1 e 2' : 'Addon '.$item['addons'] }}</x-badge>
                    @endif
                </li>
            @endforeach
        </ul>
    @else
        <p class="p-3 text-xs text-muted">{{ $empty }}</p>
    @endif
</section>
