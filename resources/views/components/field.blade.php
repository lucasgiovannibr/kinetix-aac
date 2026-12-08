@props(['name', 'label', 'type' => 'text', 'value' => null, 'autocomplete' => null])

<div>
    <label for="{{ $name }}" class="mb-1 block text-xs font-semibold text-parch-700">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
           @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
           @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
           {{ $attributes->merge(['class' => 'w-full rounded border border-parch-700/50 bg-white/70 px-3 py-2 text-sm text-ink-900 outline-none focus:border-gold-600 focus:ring-2 focus:ring-gold-500/30']) }}>
    @error($name)
        <p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>
    @enderror
</div>
