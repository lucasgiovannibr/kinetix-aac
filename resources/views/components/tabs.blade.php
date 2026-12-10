@props(['items', 'current', 'label', 'tight' => false])
{{--
    Props:
    items: [chave => ['label' => texto, 'href' => link, 'icon' => ícone (opcional), 'hint' => dica (opcional), 'count' => número (opcional)]]
    current: chave da aba/filtro ativo
    label: nome da navegação para leitor de tela (ex.: "Categoria")
    tight: botões estreitos (ex.: filtro por letra A-Z)

    Abas ou filtros em forma de botões; cada item é um link. No painel da equipe use <x-admin.tabs>.

    <x-tabs label="Categoria" :current="$type" :items="['' => ['label' => 'Todas', 'href' => route('changelog'), 'icon' => 'layers'], ...]" />
--}}
<nav aria-label="{{ $label }}" {{ $attributes->class(['rt-tabs', 'rt-tabs-tight' => $tight]) }}>
    @foreach ($items as $key => $item)
        <a href="{{ $item['href'] }}" class="rt-tab" @if ((string) $key === (string) $current) aria-current="page" @endif @isset($item['hint']) data-tooltip="{{ $item['hint'] }}" @endisset>
            @isset($item['icon'])<x-icon :name="$item['icon']" class="w-3.5 h-3.5" />@endisset
            {{ $item['label'] }}
            @isset($item['count'])<span class="rt-tab-count">{{ number_format($item['count'], 0, ',', '.') }}</span>@endisset
        </a>
    @endforeach
</nav>
