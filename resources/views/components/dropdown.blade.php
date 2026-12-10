@props(['label', 'icon' => 'ellipsis', 'align' => 'right'])
{{--
    Props:
    label: o que o menu faz, para leitor de tela e dica (ex.: "Ações de Fulano")
    icon: ícone do botão (padrão "ellipsis", os três pontinhos)
    align: right (padrão, o menu abre alinhado à direita do botão) | left

    Menu de ações "⋯": um botão que abre uma lista de <x-dropdown.item>. Fecha ao clicar fora, no item ou com Esc;
    setas ↑/↓ andam entre os itens. Use quando uma linha tem 3+ ações ou ações perigosas que não devem ficar à vista.

    <x-dropdown label="Ações de {{ $player->name }}">
        <x-dropdown.item :href="route('account.characters.edit', $player->id)" icon="square-pen">Editar</x-dropdown.item>
        <x-dropdown.item :action="route('account.characters.main', $player->id)" icon="award">Usar no ranking</x-dropdown.item>
        <x-dropdown.item :href="route('account.characters.delete', $player->id)" icon="trash-2" danger>Excluir</x-dropdown.item>
    </x-dropdown>
--}}
<div {{ $attributes->class('rt-dropdown') }} data-dropdown>
    <button type="button" class="rt-dropdown-toggle" aria-haspopup="menu" aria-expanded="false" aria-label="{{ $label }}" data-tooltip="{{ $label }}"><x-icon :name="$icon" class="w-4 h-4" /></button>
    <div role="menu" aria-label="{{ $label }}" @class(['rt-dropdown-menu', 'rt-dropdown-menu-left' => $align === 'left']) hidden>
        {{ $slot }}
    </div>
</div>
