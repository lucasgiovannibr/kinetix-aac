@props(['icon' => 'inbox'])
{{--
    Estado vazio de uma lista ou bloco.

    Props:
    icon: ícone acima do texto

    <x-admin.empty icon="receipt">Nenhum pedido encontrado com esses filtros.</x-admin.empty>
--}}
<div {{ $attributes->class('rt-admin-empty') }}>
    <x-icon :name="$icon" class="h-6 w-6 opacity-60" />
    <p>{{ $slot }}</p>
</div>
