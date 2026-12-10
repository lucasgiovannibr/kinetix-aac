@props(['name', 'index', 'row' => [], 'number' => 1, 'maxlength' => 160, 'placeholder' => 'Opção', 'details' => false, 'correctName' => null, 'correctShowIf' => null, 'error' => false])
{{--
    Uma linha do <x-form.option-list> (número, imagem, texto, descrição e botões de ordem/remover). Uso interno do option-list.

    <x-form.option-row name="options" :index="0" :row="['text' => 'Sim']" :number="1" details />
--}}
@php
    $field = fn (string $key) => "{$name}[{$index}][{$key}]";
    $imageUrl = $row['image_url'] ?? (! empty($row['image_from']) && empty($row['remove_image']) ? route('polls.option-image', $row['image_from']) : null);
@endphp
<li {{ $attributes->class(['rt-option-row', 'rt-option-row-details' => $details]) }} data-option-row>
    <span class="rt-option-row-number" data-option-number>{{ $number }}</span>
    @if ($details)
        <label class="rt-option-image" title="Escolher imagem" data-option-image>
            <img src="{{ $imageUrl }}" alt="" @if (! $imageUrl) hidden @endif data-option-preview>
            <x-icon name="image-plus" :class="'h-5 w-5 opacity-60'.($imageUrl ? ' hidden' : '')" data-option-placeholder />
            <input type="file" name="{{ $field('image') }}" accept="image/png,image/jpeg,image/gif,image/webp" class="sr-only" data-option-file>
        </label>
        <input type="hidden" name="{{ $field('image_from') }}" value="{{ $row['image_from'] ?? '' }}" data-option-image-from>
        <input type="hidden" name="{{ $field('remove_image') }}" value="{{ ! empty($row['remove_image']) ? 1 : 0 }}" data-option-remove-image>
    @endif
    <div class="min-w-0 flex-1 space-y-1">
        <input type="text" name="{{ $field('text') }}" value="{{ $row['text'] ?? '' }}" maxlength="{{ $maxlength }}"
            placeholder="{{ $placeholder }} {{ $number }}" aria-label="{{ $placeholder }} {{ $number }}"
            @class(['rt-input', 'rt-input-error' => $error]) data-option-input>
        @if ($correctName)
            <label class="flex items-center gap-1.5 text-[11px] font-semibold text-success" @if ($correctShowIf) data-show-if="{{ $correctShowIf }}" @endif>
                <input type="radio" name="{{ $correctName }}" value="{{ $index }}" @checked(! empty($row['correct'])) data-option-correct> Resposta certa
            </label>
        @endif
        @if ($details)
            <input type="text" name="{{ $field('description') }}" value="{{ $row['description'] ?? '' }}" maxlength="300"
                placeholder="Descrição curta (opcional)" aria-label="Descrição da opção {{ $number }}" class="rt-input rt-input-sm" data-option-description>
        @endif
    </div>
    <div class="rt-option-row-actions">
        @if ($details)
            <x-button type="button" variant="secondary" size="sm" icon="image-off" data-option-clear-image aria-label="Tirar a imagem" title="Tirar a imagem" @class(['invisible' => ! $imageUrl]) />
        @endif
        <x-button type="button" variant="secondary" size="sm" icon="arrow-up" data-option-up aria-label="Subir" title="Subir" />
        <x-button type="button" variant="secondary" size="sm" icon="arrow-down" data-option-down aria-label="Descer" title="Descer" />
        <x-button type="button" variant="danger" size="sm" icon="x" data-option-remove aria-label="Remover" title="Remover" />
    </div>
</li>
