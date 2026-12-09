@props(['for' => null, 'icon' => null, 'mark' => null])
{{--
    Props:
    for: id do campo
    icon: nome do <x-icon> antes do texto
    mark: required (asterisco vermelho) | optional ("(opcional)")

    Rótulo de campo. Já vem dentro de x-field, x-textarea e x-form-select; use sozinho
    só para grupos especiais (rádios, anexos).

    <x-form.label for="email" icon="mail" mark="required">E-mail</x-form.label>
--}}
<label @if ($for) for="{{ $for }}" @endif {{ $attributes->class('rt-label') }}>
    <span class="flex items-center gap-1">
        @if ($icon)<x-icon :name="$icon" class="w-3 h-3" />@endif
        {{ $slot }}
        @if ($mark === 'required')<span class="text-danger">*</span>@elseif ($mark === 'optional')<span class="font-normal text-muted">(opcional)</span>@endif
    </span>
</label>
