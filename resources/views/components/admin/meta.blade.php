@props(['icon' => null])
{{--
    Um número ou dado curto na linha de resumo do <x-admin.page-header> (slot meta).

    Props:
    icon: ícone antes do texto (opcional)

    <x-admin.meta icon="users"><strong>4</strong> personagens</x-admin.meta>
--}}
<span {{ $attributes->class('rt-admin-meta-item') }}>@if ($icon)<x-icon :name="$icon" class="h-3.5 w-3.5" />@endif{{ $slot }}</span>
