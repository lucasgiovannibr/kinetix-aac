@props(['title', 'summary' => null, 'open' => false])
{{--
    Props:
    title: texto sempre visível (clicar abre/fecha)
    summary: linha menor abaixo do título (opcional)
    open: já começa aberto

    Bloco "clique para ver mais" (<details>), com seta que gira. Vários seguidos viram uma lista com divisórias.
    O conteúdo vai no slot. No painel da equipe, detalhes pequenos de linha usam <details class="rt-admin-details">.

    <x-disclosure title="Uso de bots" summary="Proibido qualquer programa que jogue por você.">
        <p>Detalhes da regra...</p>
    </x-disclosure>
--}}
<details {{ $attributes->class('rt-disclosure')->merge(['open' => $open ?: null]) }}>
    <summary>
        <x-icon name="chevron-right" class="rt-disclosure-chevron w-3.5 h-3.5" />
        <span class="min-w-0 flex-1">
            <span class="block text-sm font-medium">{{ $title }}</span>
            @if ($summary)<span class="mt-0.5 block text-xs text-muted">{{ $summary }}</span>@endif
        </span>
    </summary>
    <div class="rt-disclosure-body">{{ $slot }}</div>
</details>
