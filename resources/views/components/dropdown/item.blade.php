@props(['href' => null, 'action' => null, 'method' => 'POST', 'icon' => null, 'danger' => false])
{{--
    Props:
    href: link (vira <a>)
    action: URL de um formulário (vira um <form> com @csrf e o botão); method: POST (padrão), PUT, PATCH ou DELETE
    icon: ícone do Lucide
    danger: item vermelho (excluir, expulsar...)
    Sem href nem action: <button type="button"> (use com data-modal-open, data-copy...). Aceita data-confirm.

    Item do menu <x-dropdown>.

    <x-dropdown.item :href="route('x.edit', $x)" icon="pencil">Editar</x-dropdown.item>
    <x-dropdown.item :action="route('x.destroy', $x)" method="DELETE" icon="trash-2" danger data-confirm="Excluir?">Excluir</x-dropdown.item>
--}}
@php($classes = ['rt-dropdown-item', 'rt-dropdown-item-danger' => $danger])
@if ($action)
    <form method="POST" action="{{ $action }}" role="none">
        @csrf
        @if (strtoupper($method) !== 'POST') @method($method) @endif
        <button {{ $attributes->class($classes)->merge(['type' => 'submit', 'role' => 'menuitem']) }}>@if ($icon)<x-icon :name="$icon" class="w-3.5 h-3.5 shrink-0" />@endif{{ $slot }}</button>
    </form>
@elseif ($href)
    <a {{ $attributes->class($classes)->merge(['href' => $href, 'role' => 'menuitem']) }}>@if ($icon)<x-icon :name="$icon" class="w-3.5 h-3.5 shrink-0" />@endif{{ $slot }}</a>
@else
    <button {{ $attributes->class($classes)->merge(['type' => 'button', 'role' => 'menuitem']) }}>@if ($icon)<x-icon :name="$icon" class="w-3.5 h-3.5 shrink-0" />@endif{{ $slot }}</button>
@endif
