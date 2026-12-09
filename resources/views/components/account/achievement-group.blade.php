@props(['grade', 'items' => [], 'selected' => [], 'perPage' => 20])
{{--
    Props:
    grade: grau das conquistas (1 a 4); vira o título e as estrelas
    items: lista de ['name', 'description', 'secret', 'unlocked'] (as não obtidas aparecem apagadas e sem caixa ativa)
    selected: nomes já escolhidos
    perPage: itens por página (as páginas trocam no navegador, sem perder o que foi marcado)

    Grupo de conquistas de um grau na tela "Exibir Conquistas do Personagem" (dentro do form com data-max-checked).

    <x-account.achievement-group :grade="2" :selected="['Alumni']"
        :items="[['name' => 'Alumni', 'description' => 'Graduado da Academia.', 'secret' => false, 'unlocked' => true]]" />
--}}
@php $total = count($items); $pages = max(1, (int) ceil($total / $perPage)); @endphp
<section {{ $attributes->class('rt-achievement-group') }} data-paginate="{{ $perPage }}">
    <header class="rt-achievement-group-head">
        <span class="flex items-center gap-1.5">
            Grau {{ $grade }}
            <span class="flex">@for ($i = 0; $i < $grade; $i++)<x-icon name="star" class="w-3.5 h-3.5 fill-current text-coin" />@endfor</span>
        </span>
        <span class="text-[10px] font-normal opacity-80">({{ number_format($total, 0, ',', '.') }} conquistas)</span>
    </header>
    <ul>
        @foreach ($items as $index => $item)
            <li @class(['rt-achievement', 'is-locked' => ! $item['unlocked']]) data-paginate-item @if ($index >= $perPage) hidden @endif>
                <x-checkbox name="displayed_achievements[]" :value="$item['name']" :checked="in_array($item['name'], $selected, true)"
                    :disabled="! $item['unlocked']" :hint="$item['description'] ?: null">
                    {{ $item['name'] }}
                    @if ($item['secret'])<x-badge soft class="ml-1">Secret</x-badge>@endif
                </x-checkbox>
            </li>
        @endforeach
    </ul>
    @if ($pages > 1)
        <footer class="rt-achievement-group-foot">
            <p class="text-[10px] text-muted" data-paginate-info data-total="{{ $total }}">Mostrando 1-{{ min($perPage, $total) }} de {{ number_format($total, 0, ',', '.') }} conquistas</p>
            <nav class="flex flex-wrap items-center justify-center gap-1" aria-label="Páginas">
                <button type="button" class="hs-page is-disabled" data-paginate-go="first" title="Primeira Página"><x-icon name="chevrons-left" class="w-3 h-3" /></button>
                <button type="button" class="hs-page is-disabled" data-paginate-go="prev" title="Página Anterior"><x-icon name="chevron-left" class="w-3 h-3" /></button>
                @for ($page = 1; $page <= $pages; $page++)
                    <button type="button" @class(['hs-page', 'is-active' => $page === 1]) data-paginate-go="{{ $page }}" @if ($page > 3) hidden @endif>{{ $page }}</button>
                @endfor
                <button type="button" class="hs-page" data-paginate-go="next" title="Próxima Página"><x-icon name="chevron-right" class="w-3 h-3" /></button>
                <button type="button" class="hs-page" data-paginate-go="last" title="Última Página"><x-icon name="chevrons-right" class="w-3 h-3" /></button>
            </nav>
        </footer>
    @endif
</section>
