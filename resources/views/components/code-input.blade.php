@props(['name' => 'code', 'digits' => true])
{{--
    Props:
    name: nome do campo (padrão "code")
    digits: true = código numérico de 6 dígitos (2FA); false = caixa de texto em maiúsculas (ex.: parte da Recovery Key)

    Caixa grande e centralizada para códigos. Demais atributos (autofocus, maxlength, placeholder...) vão para o <input>.

    <x-code-input autofocus />
    <x-code-input name="key[]" :digits="false" maxlength="5" placeholder="XXXXX" aria-label="Parte 1 da Recovery Key" />
--}}
@if ($digits)
    <input name="{{ $name }}" required inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="000000"
        {{ $attributes->class('rt-code rt-code-digits') }}>
@else
    <input name="{{ $name }}" required autocomplete="off" {{ $attributes->class('rt-code') }}>
@endif
