@props(['name', 'size' => null])
{{--
    Props:
    name: nome da guilda (o escudo mostra a inicial; o Canary não guarda logo de guilda)
    size: classe de tamanho extra, ex.: gd-logo-lg

    <x-guild.logo :name="$guild->name" size="gd-logo-lg" />
--}}
<span aria-hidden="true" {{ $attributes->class(['gd-logo', $size]) }}>{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
