@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'icon' => null, 'hint' => null, 'mark' => null, 'id' => null, 'strength' => false])
{{--
    Props:
    name: nome do campo (também é o id, se id não for passado)
    label: texto do rótulo; sem label, só o input (ex.: rótulo numa célula de tabela)
    type: text | email | password | number ...
    value: valor inicial (old() já é aplicado)
    icon: ícone do rótulo
    hint: texto de ajuda abaixo (ou <x-slot:hint> para conteúdo livre)
    mark: required | optional (marca no rótulo; o atributo required continua sendo passado à parte)
    strength: (type="password") mostra um medidor de força da senha enquanto digita; use em senha nova

    type="password" já vem com o botão de mostrar/ocultar a senha.

    Demais atributos (required, maxlength, placeholder, autocomplete, class...) vão para o <input>.

    <x-field name="email" label="E-mail" type="email" icon="mail" required />
    <x-field name="code" class="max-w-xs font-mono" maxlength="40" />
    <x-field name="password" label="Nova senha" type="password" icon="lock" autocomplete="new-password" strength required />
--}}
@php
    $id ??= $name;
@endphp
<div>
    @if ($label)<x-form.label :for="$id" :icon="$icon" :mark="$mark">{{ $label }}</x-form.label>@endif
    @if ($type === 'password')
        <div class="rt-password">
            <input id="{{ $id }}" name="{{ $name }}" type="password" {{ $attributes->class(['rt-input', 'rt-input-error' => $errors->has($name)]) }}>
            <button type="button" class="rt-password-toggle" aria-controls="{{ $id }}" aria-pressed="false" aria-label="Mostrar senha" data-tooltip="Mostrar senha" data-password-toggle>
                <x-icon name="eye" class="h-3.5 w-3.5" /><x-icon name="eye-off" class="hidden h-3.5 w-3.5" />
            </button>
        </div>
        @if ($strength)
            <div class="rt-password-meter" data-password-meter="{{ $id }}" hidden>
                <x-progress :value="0" label="Força da senha" />
                <span class="rt-hint" aria-live="polite" data-password-meter-text></span>
            </div>
        @endif
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}"
            {{ $attributes->class(['rt-input', 'rt-input-error' => $errors->has($name)]) }}>
    @endif
    @if ($hint)<div class="rt-hint">{{ $hint }}</div>@endif
    <x-form.error :name="$name" />
</div>
