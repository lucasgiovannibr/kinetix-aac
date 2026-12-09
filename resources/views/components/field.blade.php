@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null, 'icon' => null, 'hint' => null])
{{-- Campo de formulário no estilo do site (label com ícone, input pergaminho) --}}
<div>
    <label for="{{ $name }}" class="rt-label">
        <span class="flex items-center gap-1">@if ($icon)<x-icon :name="$icon" class="w-3 h-3" />@endif{{ $label }}</span>
    </label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
           @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           {{ $attributes->class(['rt-input', 'rt-input-error' => $errors->has($name)]) }}>
    @if ($hint)<p class="rt-hint">{{ $hint }}</p>@endif
    @error($name)
        <p class="rt-error">{{ $message }}</p>
    @enderror
</div>
