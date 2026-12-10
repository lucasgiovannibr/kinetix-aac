@props(['title' => null, 'icon' => null, 'flush' => false])
{{--
    Bloco de conteúdo do painel (pergaminho com cabeçalho simples). Substitui o <x-panel> dentro do painel.

    Props:
    title: título do bloco (opcional; sem título e sem slot actions, não há cabeçalho)
    icon: ícone do título
    flush: true tira o espaçamento interno (para tabelas que encostam nas bordas)

    Slots: actions (lado direito do cabeçalho: filtros, busca, botões), footer (rodapé: paginação, botões)

    <x-admin.card title="Pedidos" icon="receipt" flush>
        <x-slot:actions><x-admin.chip href="?status=paid" :count="12">Pagos</x-admin.chip></x-slot:actions>
        <x-table>...</x-table>
        <x-slot:footer><x-pagination :paginator="$orders" label="pedidos" /></x-slot:footer>
    </x-admin.card>
--}}
<section {{ $attributes->class('rt-admin-card') }}>
    @if ($title || isset($actions))
        <div class="rt-admin-card-head">
            @if ($title)<h2 class="rt-admin-card-title">@if ($icon)<x-icon :name="$icon" class="h-3.5 w-3.5" />@endif{{ $title }}</h2>@endif
            @isset($actions)<div class="flex flex-1 flex-wrap items-center justify-end gap-2">{{ $actions }}</div>@endisset
        </div>
    @endif
    <div @class(['rt-admin-card-body' => ! $flush])>{{ $slot }}</div>
    @isset($footer)<div class="rt-admin-card-foot">{{ $footer }}</div>@endisset
</section>
