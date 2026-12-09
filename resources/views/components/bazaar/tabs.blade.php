@props(['tabs', 'active', 'url'])
{{--
    Props:
    tabs: [chave => [rótulo, ícone Lucide]]
    active: chave da aba atual
    url: URL da página; cada aba vira ?tab=chave

    Menu de abas vertical (página de detalhes do Char Bazaar), com o título da aba ativa sobre o conteúdo.
    No celular o menu vira um <select> que troca sozinho. O conteúdo da aba ativa vai no slot.

    <x-bazaar.tabs :tabs="['general' => ['Geral', 'layout-dashboard']]" active="general" :url="route('bazaar.show', 1)">...</x-bazaar.tabs>
--}}
<div {{ $attributes->class('bz-tabs') }}>
    <form method="GET" action="{{ $url }}" data-autosubmit class="sm:hidden">
        <x-select name="tab" aria-label="Detalhes do personagem" class="w-full">
            @foreach ($tabs as $key => [$label])
                <option value="{{ $key }}" @selected($key === $active)>{{ $label }}</option>
            @endforeach
        </x-select>
    </form>
    <nav class="bz-tabs-menu hidden sm:flex" aria-label="Detalhes do personagem">
        @foreach ($tabs as $key => [$label, $icon])
            <a href="{{ $url }}?tab={{ $key }}" @class(['is-active' => $key === $active]) @if ($key === $active) aria-current="page" @endif>
                <x-icon :name="$icon" class="w-[15px] h-[15px] shrink-0" />
                <span class="flex-1">{{ $label }}</span>
                @if ($key === $active)<x-icon name="chevron-right" class="w-3 h-3" />@endif
            </a>
        @endforeach
    </nav>
    <section class="bz-tabs-body">
        <h2 class="bz-tabs-title"><x-icon :name="$tabs[$active][1]" class="w-[19px] h-[19px]" />{{ $tabs[$active][0] }}</h2>
        {{ $slot }}
    </section>
</div>
