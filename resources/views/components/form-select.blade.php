@props(['name', 'label' => null, 'options' => null, 'selected' => null, 'placeholder' => null, 'icon' => null, 'hint' => null, 'mark' => null, 'id' => null])
{{--
    Props:
    name, label, icon, hint, mark, id: iguais às do x-field
    options: [valor => rótulo], lista simples (valor = rótulo) ou <option> no slot
    selected: valor escolhido (old() já é aplicado)
    placeholder: primeira opção com value=""

    Select de formulário (com rótulo e erro). Para filtros de lista, use x-select.

    <x-form-select name="sex" label="Sexo" icon="users" :options="[1 => 'Masculino', 0 => 'Feminino']" />
    <x-form-select name="leader" label="Líder" required>
        @foreach ($characters as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
    </x-form-select>
--}}
@php
    $id ??= $name;
    $current = old($name, $selected);
    $options = $options === null ? [] : (array_is_list($options) ? array_combine($options, $options) : $options);
@endphp
<div>
    @if ($label)<x-form.label :for="$id" :icon="$icon" :mark="$mark">{{ $label }}</x-form.label>@endif
    <select id="{{ $id }}" name="{{ $name }}" {{ $attributes->class(['rt-input', 'rt-input-error' => $errors->has($name)]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected($current !== null && (string) $current === (string) $value)>{{ $text }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @if ($hint)<div class="rt-hint">{{ $hint }}</div>@endif
    <x-form.error :name="$name" />
</div>
