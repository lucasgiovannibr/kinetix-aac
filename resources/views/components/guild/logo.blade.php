@props(['name', 'size' => null, 'src' => null])
{{--
    Props:
    name: nome da guilda (sem logo, o escudo mostra a inicial)
    size: classe de tamanho extra, ex.: gd-logo-lg
    src: URL do logo enviado pela guilda (GuildProfile::logoUrl); null = escudo padrão

    <x-guild.logo :name="$guild->name" size="gd-logo-lg" />
    <x-guild.logo :name="$g->name" :src="$g->logo" />
--}}
@if ($src)
    <img src="{{ $src }}" alt="" aria-hidden="true" width="64" height="64" loading="lazy" {{ $attributes->class(['gd-logo', 'gd-logo-img', $size]) }}>
@else
    <span aria-hidden="true" {{ $attributes->class(['gd-logo', $size]) }}>{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
@endif
