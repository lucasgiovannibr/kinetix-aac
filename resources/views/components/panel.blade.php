@props(['title', 'icon' => null, 'bodyClass' => ''])
{{--
    Props:
    title, icon: título e ícone do cabeçalho
    bodyClass: classes extras no corpo

    Painel de conteúdo: cabeçalho em imagem (header-editable.png) + corpo pergaminho dourado.
    Slots opcionais: $heading (substitui o título) e $actions (à direita do cabeçalho).

    <x-panel title="Notícias" icon="newspaper">...</x-panel>
--}}
<div {{ $attributes }}>
    <div class="ph-header">
        <div class="ph-headerContent">
            @if ($icon)<span class="ph-titleIcon"><x-icon :name="$icon" class="w-4 h-4" /></span>@endif
            <h2 class="ph-title">{{ $heading ?? $title }}</h2>
            @isset($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endisset
        </div>
    </div>
    <div @class(['pb-body', $bodyClass])><div class="pb-content">{{ $slot }}</div></div>
</div>
