@props(['type' => 'text'])
{{--
    Props:
    type: text | number | search ...

    Campo compacto dos filtros de lista (par do x-select). Sem rótulo nem erro:
    para formulários use x-field. Demais atributos vão direto para o <input>.

    <x-input name="search" :value="$search" maxlength="30" placeholder="Nome da guilda" />
    <x-input name="level_min" type="number" min="0" :value="$min" aria-label="Nível mínimo" />
--}}
<input type="{{ $type }}" {{ $attributes->class('rt-control') }}>
