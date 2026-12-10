@props(['icon' => null, 'tone' => null, 'compact' => false])
{{--
    Props:
    icon: ícone acima do texto (opcional)
    tone: success = ícone verde (ex.: "nenhuma punição", que é uma boa notícia)
    compact: menos espaço em cima e embaixo (lista curta dentro de card)

    Estado vazio de lista ou bloco ("Nenhum ... encontrado"). Slot $action para um botão logo abaixo.
    No painel da equipe use <x-admin.empty>.

    <x-empty icon="ticket">Nenhum ticket encontrado.</x-empty>
    <x-empty compact>Nenhuma bênção.</x-empty>
    <x-empty icon="refresh">
        Você não tem nenhuma assinatura ativa.
        <x-slot:action><x-button size="sm" :href="route('shop.subscriptions')">Ver planos</x-button></x-slot:action>
    </x-empty>
--}}
<div {{ $attributes->class(['rt-empty', 'rt-empty-compact' => $compact]) }}>
    @if ($icon)<x-icon :name="$icon" @class(['rt-empty-icon', 'text-success opacity-100' => $tone === 'success']) />@endif
    <p>{{ $slot }}</p>
    @isset($action)<div class="rt-empty-action">{{ $action }}</div>@endisset
</div>
