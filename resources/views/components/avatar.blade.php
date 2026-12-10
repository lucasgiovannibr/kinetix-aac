@props(['name' => null, 'src' => null, 'size' => 'md', 'tone' => null])
{{--
    Props:
    name: nome da pessoa/conta; sem imagem, mostra a inicial
    src: URL de uma imagem (opcional)
    size: sm (24px) | md (28px) | lg (40px)
    tone: cor do círculo: secondary | success | danger | gold | purple | info; sem tone, a cor sai do nome
          (o mesmo nome sempre tem a mesma cor)

    Círculo com a inicial (ou a imagem) de alguém. É decorativo: escreva o nome ao lado.

    <x-avatar :name="$account->name" />
    <x-avatar name="Bubble" size="lg" tone="gold" />
--}}
@php
    $tones = ['secondary', 'success', 'gold', 'purple', 'info', 'danger'];
    $tone ??= $name ? $tones[abs(crc32(mb_strtolower($name))) % count($tones)] : 'secondary';
    $initial = $name ? mb_strtoupper(mb_substr(trim($name), 0, 1)) : '?';
@endphp
<span {{ $attributes->class(['rt-avatar', 'rt-avatar-'.$size, 'rt-avatar-'.$tone]) }} aria-hidden="true">@if ($src)<img src="{{ $src }}" alt="" loading="lazy">@else{{ $initial }}@endif</span>
