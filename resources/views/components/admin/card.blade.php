@props(['title' => null, 'icon' => null, 'flush' => false])
{{--
    Bloco de conteúdo do painel: faixa azul do título (a mesma arte dos painéis do site) + caixa de pergaminho.
    A faixa tem altura fixa e só o miolo azul estica na largura, então a arte nunca deforma.

    Props:
    title: título na faixa azul (opcional; sem título não há faixa)
    icon: ícone do título
    flush: true tira o espaçamento interno (para tabelas que encostam nas bordas)

    Slots:
    actions: com título, fica à direita da faixa (coisas curtas: um botão "Ver tudo");
             sem título, vira a barra de filtros no topo da caixa
    toolbar: barra de filtros (chips, busca) logo abaixo da faixa, para blocos com título
    footer: rodapé (paginação, botões)

    <x-admin.card title="Últimas vendas" icon="receipt" flush>
        <x-slot:actions><x-button variant="secondary" size="sm" href="#">Ver tudo</x-button></x-slot:actions>
        <x-table>...</x-table>
    </x-admin.card>

    <x-admin.card title="Extrato" icon="list" flush>
        <x-slot:toolbar><x-admin.chip href="?direction=in">Entradas</x-admin.chip></x-slot:toolbar>
        <x-table>...</x-table>
        <x-slot:footer><x-pagination :paginator="$rows" label="movimentações" /></x-slot:footer>
    </x-admin.card>
--}}
@php
    $tools = $toolbar ?? ($title ? null : ($actions ?? null));
@endphp
<section {{ $attributes->class('rt-admin-card') }}>
    @if ($title)
        <div class="rt-admin-card-bar">
            <h2 class="rt-admin-card-title">@if ($icon)<x-icon :name="$icon" class="h-4 w-4 shrink-0" />@endif<span class="truncate">{{ $title }}</span></h2>
            @isset($actions)<div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div class="rt-admin-card-box">
        @if ($tools)<div class="rt-admin-card-head">{{ $tools }}</div>@endif
        <div @class(['rt-admin-card-body' => ! $flush])>{{ $slot }}</div>
        @isset($footer)<div class="rt-admin-card-foot">{{ $footer }}</div>@endisset
    </div>
</section>
