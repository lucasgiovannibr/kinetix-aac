@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'icon' => null, 'hint' => null, 'mark' => null, 'id' => null])
{{--
    Props:
    name: nome do campo (também é o id, se id não for passado)
    label: texto do rótulo; sem label, só o input (ex.: rótulo numa célula de tabela)
    type: text | email | password | number ...
    value: valor inicial (old() já é aplicado)
    icon: ícone do rótulo
    hint: texto de ajuda abaixo (ou <x-slot:hint> para conteúdo livre)
    mark: required | optional (marca no rótulo; o atributo required continua sendo passado à parte)

    Demais atributos (required, maxlength, placeholder, autocomplete, class...) vão para o <input>.

    <x-field name="email" label="E-mail" type="email" icon="mail" required />
    <x-field name="code" class="max-w-xs font-mono" maxlength="40" />
--}}
@php
    $id ??= $name;
@endphp
<div>
    @if ($label)<x-form.label :for="$id" :icon="$icon" :mark="$mark">{{ $label }}</x-form.label>@endif
    <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        {{ $attributes->class(['rt-input', 'rt-input-error' => $errors->has($name)]) }}>
    @if ($hint)<div class="rt-hint">{{ $hint }}</div>@endif
    <x-form.error :name="$name" />
</div>
