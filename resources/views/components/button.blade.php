@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'submit', 'icon' => null, 'iconRight' => null, 'disabled' => false, 'block' => false, 'as' => null])
{{--
    Props:
    variant: primary | secondary | success | danger
    size: sm | md | lg
    href: com href vira <a>; sem href vira <button>
    type: só para <button>: submit | button | reset
    icon: nome do <x-icon> antes do texto
    iconRight: nome do <x-icon> depois do texto
    disabled: <button disabled> ou <span aria-disabled> (link desativado)
    block: ocupa a largura toda
    as: força a tag (ex.: summary, label) quando não é link nem botão

    Botão padrão do site. Use SEMPRE este componente em vez de escrever class="rt-btn".

    <x-button>Salvar</x-button>
    <x-button variant="secondary" :href="route('account')">Cancelar</x-button>
    <x-button variant="danger" size="sm" icon="file-warning">Excluir</x-button>
    <x-button :href="$url" :disabled="! $url" icon-right="chevron-right">Próxima</x-button>
--}}
@php
    $tag = $as ?? ($href === null ? 'button' : ($disabled ? 'span' : 'a'));
    $iconClass = $size === 'lg' ? 'w-3.5 h-3.5' : 'w-3 h-3';
    $extra = match ($tag) {
        'a' => ['href' => $href],
        'button' => ['type' => $type, 'disabled' => (bool) $disabled],
        default => ['aria-disabled' => $disabled ? 'true' : null],
    };
@endphp
<{{ $tag }} {{ $attributes->merge($extra)->class([
    'rt-btn',
    'rt-btn-'.$variant => $variant !== 'primary',
    'rt-btn-sm' => $size === 'sm',
    'rt-btn-lg' => $size === 'lg',
    'w-full' => $block,
]) }}>
    @if ($icon)
        <x-icon :name="$icon" :class="$iconClass" />
    @endif
    {{ $slot }}
    @if ($iconRight)
        <x-icon :name="$iconRight" :class="$iconClass" />
    @endif
</{{ $tag }}>
