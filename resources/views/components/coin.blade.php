@props(['transferable' => true, 'cosmetic' => false, 'size' => 12])
{{--
    Props:
    transferable: true (padrão) = Coin transferível (icon-tibiacointrusted.png);
                  false = Coin não transferível (icon-tibiacoin.png)
    cosmetic: true = Cosmetic Token do Daily Reward (icon-currency-cosmetic.png); ignora transferable
    size: tamanho em px. Os ícones são pixel art de 12px: use múltiplos (12, 24, 36) para não borrar.

    Ícone de Coin do servidor (public/images/coins). Decorativo: o texto ao lado diz o valor.

    <x-coin /> 1.500 Coins
    <x-coin :transferable="false" />
    <x-coin :size="24" />
    <x-coin cosmetic /> 3 Cosmetic Tokens
--}}
<img src="{{ asset($cosmetic ? 'images/coins/icon-currency-cosmetic.png' : ($transferable ? 'images/coins/icon-tibiacointrusted.png' : 'images/coins/icon-tibiacoin.png')) }}"
    width="{{ $size }}" height="{{ $size }}" alt="" loading="lazy"
    {{ $attributes->class('rt-coin') }}>
