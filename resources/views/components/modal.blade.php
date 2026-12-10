@props(['id', 'title' => null, 'icon' => null, 'size' => 'md', 'tone' => null, 'dismissible' => true, 'open' => false])
{{--
    Props:
    id: id do <dialog> (usado para abrir: data-modal-open="#id")
    title, icon: título e ícone do cabeçalho (slot $heading substitui o título)
    size: sm | md | lg
    tone: info | question | success | warning | danger: ícone grande ao lado do conteúdo (modal de aviso/confirmação)
    dismissible: false = não fecha no Esc, no X nem clicando fora (só pelos botões do rodapé)
    open: já abre ao carregar a página

    Janela modal no estilo dos painéis (cabeçalho azul, corpo pergaminho). Usa <dialog> nativo:
    foco preso dentro, Esc fecha e a página atrás fica inerte. Slot opcional $footer para os botões.
    Abrir: qualquer elemento com data-modal-open="#id". Fechar: data-modal-close dentro do modal.
    Para só confirmar uma ação NÃO crie modal: use data-confirm="Pergunta?" no <form>/botão/link
    (abre o modal global <x-modal.dialogs>, que já está nos layouts).

    <x-button type="button" data-modal-open="#regras">Ver regras</x-button>
    <x-modal id="regras" title="Regras" icon="scroll-text">
        <p>...</p>
        <x-slot:footer><x-button type="button" data-modal-close>Entendi</x-button></x-slot:footer>
    </x-modal>

    <x-modal id="sair-guilda" size="sm" tone="danger" title="Sair da guilda">
        Você perde o rank e precisa de convite para voltar.
        <x-slot:footer>
            <x-button type="button" variant="secondary" data-modal-close>Cancelar</x-button>
            <x-button variant="danger" form="form-sair">Sair</x-button>
        </x-slot:footer>
    </x-modal>
--}}
@php
    $toneIcons = ['info' => 'info', 'question' => 'circle-help', 'success' => 'circle-check', 'warning' => 'triangle-alert', 'danger' => 'octagon-alert'];
@endphp
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" @if ($tone) aria-describedby="{{ $id }}-body" @endif
    @unless ($dismissible) data-modal-static @endunless @if ($open) data-modal-autoopen @endif
    {{ $attributes->class(['rt-modal', 'rt-modal-'.$size]) }}>
    <div class="rt-modal-box">
        <div class="rt-modal-head">
            @if ($icon)<x-icon :name="$icon" class="w-4 h-4 shrink-0" />@endif
            <h2 id="{{ $id }}-title" class="rt-modal-title">{{ $heading ?? $title }}</h2>
            @if ($dismissible)
                <button type="button" class="rt-modal-x" data-modal-close aria-label="Fechar"><x-icon name="x" class="w-4 h-4" /></button>
            @endif
        </div>
        <div id="{{ $id }}-body" @class(['rt-modal-body', 'rt-modal-toned' => $tone])>
            @if ($tone)
                <span class="rt-modal-tone rt-modal-tone-{{ $tone }}" data-modal-tone><x-icon :name="$toneIcons[$tone] ?? 'info'" class="w-5 h-5" /></span>
                <div class="min-w-0 flex-1">{{ $slot }}</div>
            @else
                {{ $slot }}
            @endif
        </div>
        @isset($footer)
            <div class="rt-modal-foot">{{ $footer }}</div>
        @endisset
    </div>
</dialog>
