@props(['value'])
{{--
    Nota de 1 a 5 em estrelas (avaliação do atendimento).

    Props:
    value: nota de 1 a 5

    <x-ticket.stars :value="4" />
--}}
<span {{ $attributes->class('inline-flex items-center gap-0.5 text-coin') }} role="img" aria-label="Nota {{ $value }} de 5">
    @for ($i = 1; $i <= 5; $i++)
        <x-icon name="star" @class(['h-4 w-4', 'fill-current' => $i <= $value, 'opacity-40' => $i > $value]) />
    @endfor
    <span class="ml-1 text-xs font-semibold">{{ $value }}/5</span>
</span>
