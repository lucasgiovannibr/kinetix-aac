@props(['column', 'sort', 'direction' => 'asc', 'first' => 'asc', 'align' => 'left'])
{{--
    Props:
    column: valor de ?sort= desta coluna
    sort: coluna ordenada agora
    direction: direção atual (asc | desc), vinda de ?dir=
    first: direção no primeiro clique nesta coluna (asc; desc para números como level)
    align: left | center | right

    Cabeçalho de coluna que ordena a lista: clicar ordena por ela; clicar de novo inverte. Mantém os outros
    filtros da URL e volta para a página 1. O controller lê ?sort= e ?dir= (valide os dois).

    <x-table.sort column="name" :sort="$sort" :direction="$dir">Nome</x-table.sort>
    <x-table.sort column="level" :sort="$sort" :direction="$dir" first="desc" align="center">Nível</x-table.sort>
--}}
@php
    $isCurrent = $column === $sort;
    $next = $isCurrent ? ($direction === 'asc' ? 'desc' : 'asc') : $first;
@endphp
<th {{ $attributes->class(['rt-th-sort', 'text-center' => $align === 'center', 'text-right' => $align === 'right'])->merge(['aria-sort' => $isCurrent ? ($direction === 'asc' ? 'ascending' : 'descending') : null]) }}>
    <a href="{{ request()->fullUrlWithQuery(['sort' => $column, 'dir' => $next, 'page' => null]) }}" @class(['rt-sort', 'is-active' => $isCurrent])>{{ $slot }}<x-icon :name="$isCurrent ? ($direction === 'asc' ? 'arrow-up' : 'arrow-down') : 'arrow-up-down'" class="rt-sort-icon w-3 h-3" /></a>
</th>
