@props(['variant' => 'list', 'scroll' => false])
{{--
    Props:
    variant: list (cabeçalho em cima, linhas zebradas) | info (pares rótulo → valor, <th> na esquerda)
    scroll: envolve numa caixa com rolagem horizontal (tabelas largas no celular)

    Tabela padrão do site. O slot recebe o conteúdo da tabela (<thead>, <tbody>).
    Alinhamento e largura de coluna vão por utilities na célula (text-right, text-center, w-14).

    <x-table scroll class="min-w-max">
        <thead><tr><th>Nome</th><th class="text-right">Nível</th></tr></thead>
        <tbody>@foreach ($players as $p)<tr><td>{{ $p->name }}</td><td class="text-right">{{ $p->level }}</td></tr>@endforeach</tbody>
    </x-table>

    <x-table variant="info">
        <tbody><tr><th>Nome</th><td>{{ $character->name }}</td></tr></tbody>
    </x-table>
--}}
@if ($scroll)
    <div class="overflow-x-auto">
@endif
<table {{ $attributes->class(['rt-table', 'rt-table-info' => $variant === 'info']) }}>
    {{ $slot }}
</table>
@if ($scroll)
    </div>
@endif
