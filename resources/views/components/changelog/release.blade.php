@props(['release', 'latest' => false, 'preview' => 5])
{{--
    Props:
    release: App\Models\Changelog
    latest: mostra o selo "Mais recente" (última versão da categoria)
    preview: quantas alterações aparecem antes do botão "Ver todas" (0 = todas)

    Uma versão do Changelog: categoria, versão, quantidade de alterações, data e a lista.
    Listas longas mostram só as primeiras e um botão que abre o resto (data-toggle-target).

    <x-changelog.release :release="$release" :latest="in_array($release->id, $latestIds)" />
--}}
@php
    $items = $release->items();
    $shown = $preview > 0 ? array_slice($items, 0, $preview) : $items;
    $rest = $preview > 0 ? array_slice($items, $preview) : [];
    $restId = 'cl-more-'.$release->id;
    $count = count($items);
@endphp
<article {{ $attributes->class(['cl-release', 'is-'.$release->type]) }}>
    <header class="cl-release-head">
        <x-badge :variant="$release->type === 'client' ? 'info' : 'neutral'" :icon="$release->typeIcon()">{{ $release->typeLabel() }}</x-badge>
        @if ($latest)<x-badge variant="gold" soft icon="sparkles">Mais recente</x-badge>@endif
        <h3 class="cl-release-version">{{ $release->version }}</h3>
        <span class="ml-auto text-[10px] text-muted">{{ $count }} {{ $count === 1 ? 'alteração' : 'alterações' }} · {{ $release->dateLabel() }}</span>
    </header>
    <ul class="cl-release-list">
        @foreach ($shown as $item)<li>{{ $item }}</li>@endforeach
    </ul>
    @if ($rest !== [])
        <ul id="{{ $restId }}" class="cl-release-list hidden">
            @foreach ($rest as $item)<li>{{ $item }}</li>@endforeach
        </ul>
        <button type="button" class="cl-release-more group" data-toggle-target="#{{ $restId }}" aria-controls="{{ $restId }}" aria-expanded="false">
            <span class="group-aria-expanded:hidden">Ver todas as {{ $count }} alterações</span>
            <span class="hidden group-aria-expanded:inline">Mostrar menos</span>
            <x-icon name="chevron-down" class="w-3 h-3 transition-transform group-aria-expanded:rotate-180" />
        </button>
    @endif
</article>
