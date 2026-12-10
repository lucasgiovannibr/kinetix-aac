@props(['tabs', 'current', 'label' => 'Seções'])
{{--
    Abas da página (cada aba é um link: ?tab=chave). Use no slot tabs do <x-admin.page-header>.

    Props:
    tabs: [chave => ['label' => texto, 'href' => link, 'count' => número opcional]]
    current: chave da aba aberta
    label: nome da navegação para leitores de tela

    <x-admin.tabs :tabs="$tabs" :current="$tab" />
--}}
<nav aria-label="{{ $label }}" {{ $attributes->class('rt-admin-tabs') }}>
    @foreach ($tabs as $key => $tab)
        <a href="{{ $tab['href'] }}" class="rt-admin-tab" @if ($key === $current) aria-current="page" @endif>
            {{ $tab['label'] }}
            @if (isset($tab['count']))<span class="rt-admin-tab-count">{{ number_format($tab['count'], 0, ',', '.') }}</span>@endif
        </a>
    @endforeach
</nav>
