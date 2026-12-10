@props(['name', 'value', 'title', 'description' => null, 'icon' => null, 'checked' => false])
{{--
    Opção de rádio em forma de cartão (ícone, nome e uma linha explicando). Agrupe várias com o mesmo name
    dentro de um <fieldset> com <x-form.label> e <x-form.error>.

    Props:
    name / value: campo e valor enviados
    title: nome da opção
    description: uma linha explicando a opção (opcional)
    icon: ícone do Lucide (opcional)
    checked: opção marcada (old() já é aplicado)

    <x-form.choice name="type" value="article" icon="newspaper" title="Notícia" description="Página própria no site." checked />
--}}
@php
    $isChecked = (string) old($name, $checked ? $value : null) === (string) $value;
@endphp
<label {{ $attributes->class('rt-choice') }}>
    <input type="radio" name="{{ $name }}" value="{{ $value }}" class="sr-only" @checked($isChecked)>
    @if ($icon)<span class="rt-choice-icon"><x-icon :name="$icon" class="h-4 w-4" /></span>@endif
    <span class="min-w-0">
        <span class="rt-choice-title">{{ $title }}</span>
        @if ($description)<span class="rt-choice-desc">{{ $description }}</span>@endif
    </span>
</label>
