{{--
    Modal global de confirmação e de aviso, usado pelo app.js no lugar de window.confirm/alert.
    Já está nos layouts (app e admin): não inclua em views.

    Quem usa:
    <form data-confirm="Excluir a notícia?"> / <x-button data-confirm="..."> / <a data-confirm="...">
    Opcionais no mesmo elemento: data-confirm-title, data-confirm-button (texto do botão),
    data-confirm-variant (primary|success|danger), data-confirm-type="Texto" (o botão só libera depois de
    digitar esse texto, ex.: o nome da guilda, para ações sem volta). Sem eles, o botão do modal copia o texto e a cor
    do botão que enviou o formulário (botão vermelho = confirmação vermelha).
    No JS: await confirmDialog({ message, title, confirmText, variant, typeToConfirm }) e alertDialog({ message, title, tone }).
--}}
<x-modal id="rt-dialog" size="sm" tone="question" title="Confirmar ação" data-dialog>
    <p class="whitespace-pre-line" data-dialog-message></p>
    <div class="mt-3" data-dialog-type hidden>
        <label for="rt-dialog-type" class="mb-1 block text-[11px]">Para confirmar, digite <strong class="select-all" data-dialog-type-text></strong>:</label>
        <x-input id="rt-dialog-type" autocomplete="off" spellcheck="false" class="w-full" />
    </div>
    <x-slot:footer>
        <x-button type="button" variant="secondary" data-modal-close data-dialog-cancel>Cancelar</x-button>
        <x-button type="button" data-dialog-confirm>Confirmar</x-button>
    </x-slot:footer>
    @foreach (['info' => 'info', 'question' => 'circle-help', 'success' => 'circle-check', 'warning' => 'triangle-alert', 'danger' => 'octagon-alert'] as $tone => $icon)
        <template data-dialog-tone="{{ $tone }}"><x-icon :name="$icon" class="w-5 h-5" /></template>
    @endforeach
</x-modal>
