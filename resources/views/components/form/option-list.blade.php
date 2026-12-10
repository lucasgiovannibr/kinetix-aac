@props(['name', 'label' => null, 'values' => [], 'min' => 2, 'max' => 10, 'maxlength' => 160, 'placeholder' => 'Opção', 'details' => false, 'correctName' => null, 'correctShowIf' => null, 'hint' => null, 'mark' => null])
{{--
    Lista editável de opções (uma linha por opção): adicionar, remover e mudar a ordem. Envia name[n][text] na ordem
    da tela (com details, também name[n][description], name[n][image], name[n][image_from] e name[n][remove_image]).
    Enter numa opção cria a próxima; colar várias linhas numa caixa cria uma opção por linha.

    Props:
    name: nome do campo (vai como name[n][...])
    label: rótulo acima da lista
    values: opções iniciais: textos, ou ['text', 'description', 'image_from', 'image_url'] (old() já é aplicado)
    min / max: quantas opções no mínimo (linhas sempre na tela) e no máximo
    maxlength: tamanho máximo do texto de cada opção
    placeholder: texto das caixas vazias ("Opção 1", "Opção 2"...)
    details: mostra descrição curta e imagem em cada opção (o <form> precisa de enctype="multipart/form-data")
    correctName: nome de um rádio "Resposta certa" em cada linha (valor = índice da linha), para quiz
    correctShowIf: data-show-if desse rádio (ex.: type=quiz)
    hint / mark: como no <x-field>

    <x-form.option-list name="options" label="Opções" :values="['Sim', 'Não']" :max="10" mark="required" />
    <x-form.option-list name="options" label="Opções" :values="$rows" details />
--}}
@php
    $rows = collect(old($name, $values))->map(fn ($row) => is_array($row) ? $row : ['text' => $row])->all();
    if ($correctName && old($correctName) !== null) {
        $rows = collect($rows)->map(fn ($row, $key) => ['correct' => (string) $key === (string) old($correctName)] + $row)->all();
    }
    $rows = array_values($rows);
    while (count($rows) < $min) {
        $rows[] = ['text' => ''];
    }
    $hasError = $errors->has($name) || $errors->has($name.'.*');
@endphp
<div {{ $attributes->class('rt-option-list') }} data-option-list data-min="{{ $min }}" data-max="{{ $max }}" data-placeholder="{{ $placeholder }}">
    @if ($label)<x-form.label :mark="$mark">{{ $label }}</x-form.label>@endif

    <ol class="rt-option-list-items" data-option-items>
        @foreach ($rows as $i => $row)
            <x-form.option-row :name="$name" :index="$i" :row="$row" :number="$i + 1" :maxlength="$maxlength" :placeholder="$placeholder" :details="$details" :correct-name="$correctName" :correct-show-if="$correctShowIf" :error="$hasError" />
        @endforeach
    </ol>
    <template data-option-template>
        <x-form.option-row :name="$name" index="__i__" :row="[]" :number="0" :maxlength="$maxlength" :placeholder="$placeholder" :details="$details" :correct-name="$correctName" :correct-show-if="$correctShowIf" />
    </template>

    <div class="mt-2 flex flex-wrap items-center gap-2">
        <x-button type="button" variant="secondary" size="sm" icon="plus" data-option-add>Adicionar opção</x-button>
        <span class="text-[11px] text-muted"><span data-option-count>{{ count($rows) }}</span> de {{ $max }}</span>
    </div>
    @if ($hint)<div class="rt-hint">{{ $hint }}</div>@endif
    <x-form.error :name="$name" />
    <x-form.error :name="$name.'.*'" />
</div>
