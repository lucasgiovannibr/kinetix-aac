<?php

/*
 * Ícones (Blade Icons). Nas views use sempre <x-icon name="..."> (resources/views/components/icon.blade.php):
 * ele escolhe o desenho no Lucide (pacote mallardduck/blade-lucide-icons, prefixo "lucide")
 * ou no conjunto "brand" abaixo, para logos de marcas que o Lucide não tem.
 * Catálogo do Lucide: https://lucide.dev/icons
 */
return [

    'sets' => [
        // Logos de marcas (Discord, Google...): um .svg por arquivo em resources/svg/brands.
        'brand' => [
            'path' => 'resources/svg/brands',
            'prefix' => 'brand',
        ],
    ],

    'class' => '',

    'attributes' => [
        'aria-hidden' => 'true',
    ],

    'fallback' => '',

    // Desligado: o pacote registraria um <x-icon> próprio por cima do nosso componente.
    'components' => [
        'disabled' => true,
        'default' => null,
    ],

];
