@props(['trusted' => false, 'size' => 12])
{{--
    Props:
    trusted: false = Coin transferível (laranja); true = Coin trusted / não transferível (roxo)
    size: tamanho em px. Os ícones são pixel art de 12px: use múltiplos (12, 24, 36) para não borrar.

    Ícone de Coin do servidor (public/images/coins). Decorativo: o texto ao lado diz o valor.

    <x-coin /> 1.500 Coins
    <x-coin trusted />
    <x-coin :size="24" />
--}}
<img src="{{ asset($trusted ? 'images/coins/icon-tibiacointrusted.png' : 'images/coins/icon-tibiacoin.png') }}"
    width="{{ $size }}" height="{{ $size }}" alt="" loading="lazy"
    {{ $attributes->class('rt-coin') }}>
