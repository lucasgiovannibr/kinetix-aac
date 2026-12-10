@props(['action', 'value' => '', 'name' => 'search', 'placeholder' => 'Buscar', 'label' => null, 'keep' => [], 'button' => null, 'active' => false, 'inputClass' => 'w-56 max-w-full', 'maxlength' => 60])
{{--
    Props:
    action: link da lista
    value: termo buscado agora
    name: nome do campo (padrão "search")
    placeholder: exemplo do que buscar
    label: nome do campo para leitor de tela (padrão = placeholder)
    keep: filtros da URL a manter [nome => valor] (vazios são ignorados); "Limpar" volta só com eles
    button: texto do botão (sem ele, só a lupa)
    active: há filtro do slot em uso? (mostra "Limpar" mesmo com a busca vazia)
    input-class: largura do campo (padrão "w-56 max-w-full"; "min-w-0 flex-1" para ocupar a linha)
    Slot: outros filtros (<x-select>, <x-input type="date">) antes do campo de busca.

    Busca de lista (GET) com lupa e link "Limpar" quando há algo filtrado.

    <x-search-bar :action="route('admin.payments')" :value="$search" placeholder="Pedido ou conta" :keep="['status' => $status]" />
    <x-search-bar :action="route('admin.tickets')" :value="$search" :keep="['status' => $status]" :active="$category !== ''">
        <x-select name="category" :options="$categories" :selected="$category" placeholder="Todas" aria-label="Categoria" class="w-44" />
    </x-search-bar>
--}}
@php
    $kept = array_filter($keep, fn ($v) => $v !== null && $v !== '' && $v !== false);
    $clearUrl = $kept ? $action.(str_contains($action, '?') ? '&' : '?').http_build_query($kept) : $action;
@endphp
<form method="GET" action="{{ $action }}" role="search" {{ $attributes->class('rt-search-bar') }}>
    @foreach ($kept as $keptName => $keptValue)
        <input type="hidden" name="{{ $keptName }}" value="{{ $keptValue === true ? 1 : $keptValue }}">
    @endforeach
    {{ $slot }}
    <x-input type="search" :name="$name" :value="$value" :maxlength="$maxlength" :placeholder="$placeholder" :aria-label="$label ?? $placeholder" :class="$inputClass" />
    <x-button size="sm" icon="search" :aria-label="$button ? null : 'Buscar'" class="h-[30px]">{{ $button }}</x-button>
    @if ((string) $value !== '' || $active)<a href="{{ $clearUrl }}" class="rt-search-bar-clear"><x-icon name="x" class="w-3 h-3" />Limpar</a>@endif
</form>
