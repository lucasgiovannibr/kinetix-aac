@props(['lines' => 3, 'variant' => 'text'])
{{--
    Props:
    lines: quantas linhas (variant text; a última fica mais curta)
    variant: text (linhas) | box (bloco; altura pela class, ex.: "h-24") | avatar (círculo)

    Bloco cinza com brilho no lugar de algo que ainda está carregando. Para escurecer uma lista inteira
    enquanto o filtro carrega a próxima página, use data-loading-target="#lista" no <form> GET.

    <x-skeleton :lines="4" />
    <x-skeleton variant="box" class="h-24" />
    <x-skeleton variant="avatar" class="size-10" />
--}}
@if ($variant === 'text')
    <div {{ $attributes->class('rt-skeleton-lines') }} aria-hidden="true">
        @for ($i = 1; $i <= $lines; $i++)<span @class(['rt-skeleton', 'w-3/5' => $i === $lines && $lines > 1])></span>@endfor
    </div>
@else
    <span {{ $attributes->class(['rt-skeleton', 'block', 'rounded-full' => $variant === 'avatar']) }} aria-hidden="true"></span>
@endif
