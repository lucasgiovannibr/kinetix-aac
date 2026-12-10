@props(['name', 'value', 'checked' => false, 'hint' => null, 'error' => false])
{{--
    Props:
    name, value: do <input type="radio">
    checked: marcado de início (passe old('campo', $valor) === 'valor' quando quiser manter após erro)
    hint: segunda linha menor, abaixo do texto
    error: mostra a mensagem de erro do campo abaixo (use só no último rádio do grupo, ou <x-form.error> depois do grupo)

    Rádio personalizado (par do x-checkbox). Slot: texto ao lado. Demais atributos (required, disabled...) vão para o input.
    Para um grupo com título, use <x-form.label> + vários <x-radio> + <x-form.error name>.

    <x-radio name="search_by" value="name" :checked="$by === 'name'">Nome do Personagem</x-radio>
    <x-radio name="plan" value="vip" checked hint="Renova todo mês.">VIP mensal</x-radio>
--}}
<div>
    <label class="rt-check-label flex cursor-pointer items-start gap-2 text-xs">
        <input type="radio" name="{{ $name }}" value="{{ $value }}" @checked($checked) {{ $attributes->class('rt-radio') }}>
        <span>
            {{ $slot }}
            @if ($hint)<span class="block text-[10px] text-muted">{{ $hint }}</span>@endif
        </span>
    </label>
    @if ($error)<x-form.error :name="$name" />@endif
</div>
