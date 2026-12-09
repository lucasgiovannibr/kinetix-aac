@props(['name', 'class' => 'w-3.5 h-3.5'])
{{--
    Props:
    name: nome do ícone no Lucide (https://lucide.dev/icons), ex.: crown, user-plus, shield-check.
          Logos de marcas (discord, google) vêm de resources/svg/brands.
    class: tamanho/cor (padrão w-3.5 h-3.5); a cor segue o texto (currentColor).

    Ícone do site. Use SEMPRE este componente; não cole <svg> nas views.

    <x-icon name="crown" />
    <x-icon name="discord" class="w-4 h-4" />

    Nome que não existe não derruba a página: aparece um "?" e o erro vai para o log.
--}}
@php
    $aliases = ['refresh' => 'refresh-cw'];
    $brands = ['discord', 'google'];
    $icon = in_array($name, $brands, true) ? 'brand-'.$name : 'lucide-'.($aliases[$name] ?? $name);

    try {
        $svg = svg($icon, $class, $attributes->getAttributes());
    } catch (\BladeUI\Icons\Exceptions\SvgNotFound $e) {
        report($e);
        $svg = svg('lucide-circle-help', $class, $attributes->getAttributes());
    }
@endphp
{{ $svg }}
