@props(['online', 'label' => false, 'showOffline' => false, 'offlineTone' => 'muted', 'pulse' => false])
{{--
    Props:
    online: está online?
    label: escreve "Online"/"Offline" ao lado da bolinha (verde/cinza)
    show-offline: mostra a bolinha cinza quando offline (sem isso e sem label, offline não mostra nada)
    offline-tone: muted (padrão, cinza) | danger (vermelho: servidor fora do ar)
    pulse: bolinha pulsando (destaque, ex.: contador de online do rodapé)

    Indicador de online. Com a bolinha sozinha, a dica ao passar o mouse diz "Online"/"Offline".

    <x-character.link :name="$p->name" /> <x-online-dot :online="$p->online" />
    <x-online-dot :online="$m->online" label />
    <x-online-dot :online="$world['up']" label offline-tone="danger" />
--}}
@if ($online || $label || $showOffline)<span {{ $attributes->class(['rt-online', 'is-online' => $online, 'rt-online-danger' => $offlineTone === 'danger', 'rt-online-pulse' => $pulse])->merge(['data-tooltip' => $label ? null : ($online ? 'Online' : 'Offline'), 'role' => $label ? null : 'img', 'aria-label' => $label ? null : ($online ? 'Online' : 'Offline')]) }}><span class="rt-online-dot"></span>@if ($label){{ $online ? 'Online' : 'Offline' }}@endif</span>@endif
