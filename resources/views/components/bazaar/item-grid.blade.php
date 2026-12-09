@props(['label', 'items', 'total', 'search', 'placeholder' => 'Buscar...', 'keep' => [], 'empty' => 'Nenhum item.'])
{{--
    Props:
    label: texto antes do total (ex.: Total de itens únicos)
    items: paginator (ou lista) de ['name' => ..., 'count' => ...]
    total: número mostrado no topo (ex.: itens únicos antes da busca)
    search: nome do campo de busca na URL (ex.: q)
    placeholder: texto do campo de busca
    keep: outros parâmetros da URL a manter ao buscar (ex.: ['tab' => 'items', 'inbox_q' => '...'])
    empty: texto quando não há itens

    Grade de itens da aba Itens do Char Bazaar: um quadrado por tipo de item, com a quantidade no canto (99+ acima de 99).

    <x-bazaar.item-grid label="Total de itens únicos" :items="[['name' => 'Gold Coin', 'count' => 150], ['name' => 'Magic Plate Armor', 'count' => 1]]" :total="2" search="q" :keep="['tab' => 'items']" />
--}}
<section {{ $attributes->class('bz-stats') }}>
    <form method="GET" class="bz-cosmetics-title flex flex-wrap items-center justify-between gap-2">
        @foreach (array_filter($keep, fn ($v) => $v !== null && $v !== '') as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        <span>{{ $label }}: <strong class="text-ink">{{ number_format($total, 0, ',', '.') }}</strong></span>
        <x-input :name="$search" :value="request($search)" :placeholder="$placeholder" :aria-label="$placeholder" class="w-48" />
    </form>
    @if (count($items) > 0)
        <ul class="bz-cosmetics">
            @foreach ($items as $item)
                <li class="bz-cosmetic relative" title="{{ $item['name'] }} ({{ number_format($item['count'], 0, ',', '.') }})">
                    <x-icon name="package" class="w-5 h-5 text-muted" />
                    <span class="capitalize">{{ $item['name'] }}</span>
                    @if ($item['count'] > 1)
                        <span class="bz-item-count">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
        @if ($items instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator)
            <div class="px-3 pb-3"><x-pagination :paginator="$items" label="itens" /></div>
        @endif
    @else
        <p class="p-3 text-xs text-muted">{{ request($search) ? 'Nenhum item encontrado.' : $empty }}</p>
    @endif
</section>
