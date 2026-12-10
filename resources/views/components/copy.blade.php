@props(['value', 'label' => 'Copiar'])
{{--
    Props:
    value: o texto que vai para a área de transferência (e que aparece, se o slot estiver vazio)
    label: dica e nome do botão para leitor de tela (padrão "Copiar")

    Texto com um botão de copiar ao lado; ao copiar mostra o toast "Copiado". O slot troca o que aparece
    (ex.: um link), mas o que é copiado é sempre value. Para um botão comum que copia: data-copy-text="...".

    <x-copy :value="$code->code" />
    <x-copy value="aleta sio" class="font-mono" />
    <x-copy :value="$code->code"><a href="..." class="rt-link">{{ $code->code }}</a></x-copy>
--}}
@if ((string) $value !== '')<span {{ $attributes->class('rt-copy') }}><span class="rt-copy-value">{{ $slot->isEmpty() ? $value : $slot }}</span><button type="button" class="rt-copy-button" data-copy-text="{{ $value }}" aria-label="{{ $label }}: {{ $value }}" data-tooltip="{{ $label }}"><x-icon name="copy" class="w-3 h-3" /></button></span>@endif
