@props(['type', 'release' => null])
{{--
    Props:
    type: client | server (chave de App\Models\Changelog::TYPES)
    release: última versão publicada dessa categoria (null = nenhuma ainda)

    Card "Último cliente / Último servidor" do topo do Changelog. Leva ao filtro da categoria.

    <x-changelog.latest type="client" :release="$latest['client']" />
--}}
@php
    [$label, $icon, $description] = \App\Models\Changelog::TYPES[$type];
@endphp
<a href="{{ route('changelog', ['type' => $type]) }}" title="{{ $description }}" {{ $attributes->class(['cl-latest', 'is-'.$type]) }}>
    <span class="cl-latest-icon"><x-icon :name="$icon" class="w-5 h-5" /></span>
    <span class="min-w-0">
        <span class="block text-[10px] font-bold uppercase tracking-wide text-muted">Último {{ mb_strtolower($label) }}</span>
        <span class="block text-sm font-bold">{{ $release?->version ?? '—' }}</span>
    </span>
    @if ($release)<span class="ml-auto self-end whitespace-nowrap text-[10px] text-muted">{{ $release->dateLabel() }}</span>@endif
</a>
