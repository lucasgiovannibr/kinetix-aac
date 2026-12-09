@props(['label', 'name', 'min' => null, 'max' => null])
{{--
    Props:
    label: rótulo da linha (sem os dois-pontos)
    name: prefixo dos campos; gera <name>_min e <name>_max
    min, max: valores atuais

    Linha "Mín - Máx" dos filtros do Char Bazaar (Nível, Lance atual, Magic Level, Charm Points...).

    <x-bazaar.range label="Nível" name="level" :min="$f['level_min']" :max="$f['level_max']" />
--}}
<div {{ $attributes->class('bz-frow') }}>
    <label for="bz-{{ $name }}-min">{{ $label }}:</label>
    <div class="flex items-center gap-2">
        <x-input id="bz-{{ $name }}-min" name="{{ $name }}_min" type="number" min="0" :value="$min" placeholder="Mín" aria-label="{{ $label }} mínimo" class="w-28" />
        <span>-</span>
        <x-input name="{{ $name }}_max" type="number" min="0" :value="$max" placeholder="Máx" aria-label="{{ $label }} máximo" class="w-28" />
    </div>
</div>
