@props(['name', 'value' => '1', 'checked' => false, 'hint' => null, 'unchecked' => null])
{{--
    Props:
    name, value: do <input type="checkbox">
    checked: marcado de início (passe old('campo', $valor) quando quiser manter após erro)
    hint: segunda linha menor, abaixo do texto
    unchecked: valor enviado quando desmarcado (gera um <input hidden> antes)

    Caixa de seleção personalizada (par do x-radio). Slot: texto ao lado da caixa (pode ter links).
    Demais atributos (required, disabled...) vão para o input.

    <x-checkbox name="terms" :checked="old('terms')" required>Li e aceito as regras</x-checkbox>
    <x-checkbox name="hidden" unchecked="0" :checked="$option?->hidden" hint="Some da lista do client.">
        <strong>Ocultar personagem</strong>
    </x-checkbox>
--}}
<div>
    <label class="rt-check-label flex cursor-pointer items-start gap-2 text-xs">
        @if ($unchecked !== null)<input type="hidden" name="{{ $name }}" value="{{ $unchecked }}">@endif
        <input type="checkbox" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->class('rt-check') }}>
        <span>
            {{ $slot }}
            @if ($hint)<span class="block text-[10px] text-muted">{{ $hint }}</span>@endif
        </span>
    </label>
    <x-form.error :name="$name" />
</div>
