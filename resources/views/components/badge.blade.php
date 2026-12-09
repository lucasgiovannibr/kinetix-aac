@props(['variant' => 'neutral', 'soft' => false, 'pill' => false, 'icon' => null])
{{--
    Props:
    variant: neutral | success | danger | warning | info | gold | purple
    soft: fundo claro com texto colorido (em vez de fundo cheio e texto branco)
    pill: cantos totalmente arredondados
    icon: nome do <x-icon> antes do texto

    Selo/etiqueta curta: status, tipo, conquista.

    <x-badge variant="success">Respondido</x-badge>
    <x-badge variant="danger" soft>Não permitido</x-badge>
    <x-badge variant="gold" soft pill icon="award">Veterano</x-badge>
--}}
<span {{ $attributes->class(['rt-badge', 'rt-badge-'.$variant, 'rt-badge-soft' => $soft, 'rt-badge-pill' => $pill]) }}>
    @if ($icon)<x-icon :name="$icon" class="w-3 h-3" />@endif
    {{ $slot }}
</span>
