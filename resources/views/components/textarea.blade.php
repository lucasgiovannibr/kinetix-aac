@props(['name', 'label' => null, 'value' => null, 'icon' => null, 'hint' => null, 'mark' => null, 'id' => null, 'rows' => 4])
{{--
    Props: iguais às do x-field (name, label, value, icon, hint, mark, id) + rows (padrão 4).
    Demais atributos (required, maxlength, placeholder...) vão para o <textarea>.

    <x-textarea name="comment" label="Comentário" icon="newspaper" maxlength="255" hint="Até 255 caracteres." />
--}}
@php
    $id ??= $name;
@endphp
<div>
    @if ($label)<x-form.label :for="$id" :icon="$icon" :mark="$mark">{{ $label }}</x-form.label>@endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}"
        {{ $attributes->class(['rt-input resize-y', 'rt-input-error' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<div class="rt-hint">{{ $hint }}</div>@endif
    <x-form.error :name="$name" />
</div>
