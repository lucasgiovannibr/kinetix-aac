@props(['name', 'label' => null, 'id' => null, 'accept' => null, 'max' => null, 'maxKb' => null, 'button' => 'Escolher arquivo', 'icon' => 'upload', 'preview' => false, 'hint' => null, 'mark' => null])
{{--
    Props:
    name: nome do campo (com [] no fim quando aceita vários arquivos)
    label, mark, hint: como no <x-field>
    accept: tipos aceitos (ex.: "image/png,image/jpeg")
    max: quantos arquivos no máximo (passar max permite escolher vários)
    maxKb: tamanho máximo de cada arquivo em KB (o servidor também valida)
    button, icon: texto e ícone do botão
    preview: mostra miniaturas das imagens escolhidas

    Botão de escolher arquivo com o nome (ou "2/3 arquivos") ao lado. O JS recusa, com aviso, arquivo
    grande demais, de tipo errado ou acima do máximo. O <form> precisa de enctype="multipart/form-data".
    class vai para a caixa; os outros atributos (required, aria-label...) vão para o <input>.

    <x-file-input name="logo" label="Logo" accept="image/png,image/jpeg" :max-kb="100" preview required />
    <x-file-input name="attachments[]" label="Anexos" accept="image/*" :max="3" :max-kb="2048" preview mark="optional" />
--}}
@php
    $field = rtrim($name, '[]');
    $id ??= 'file-'.str_replace(['[', ']', '.'], '-', $field);
@endphp
<div {{ $attributes->only('class')->class('rt-file') }} data-file-input @if ($max) data-file-max="{{ $max }}" @endif @if ($maxKb) data-file-max-kb="{{ $maxKb }}" @endif>
    @if ($label)<x-form.label :for="$id" :mark="$mark">{{ $label }}</x-form.label>@endif
    <div class="flex flex-wrap items-center gap-2">
        <x-button as="label" variant="secondary" size="sm" :icon="$icon">
            {{ $button }}
            <input type="file" id="{{ $id }}" name="{{ $name }}" @if ($accept) accept="{{ $accept }}" @endif @if ($max) multiple @endif class="sr-only" data-file {{ $attributes->except('class') }}>
        </x-button>
        <span class="rt-file-status" aria-live="polite" data-file-status>{{ $max ? '0/'.$max.' arquivos' : 'Nenhum arquivo escolhido' }}</span>
    </div>
    @if ($preview)<div class="rt-file-preview" data-file-preview></div>@endif
    @if ($hint)<div class="rt-hint">{{ $hint }}</div>@endif
    <x-form.error :name="$field" />
    @if ($max)<x-form.error :name="$field.'.*'" />@endif
</div>
