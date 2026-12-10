@extends('layouts.app')

@section('title', 'Changelog')

@section('content')
    <x-panel title="Changelog" icon="scroll-text">
        <p class="mb-3 text-xs">Todas as atualizações publicadas, da mais recente para a mais antiga. Busque no histórico completo ou filtre por categoria.</p>

        <div class="mb-3 grid grid-cols-1 gap-2 sm:grid-cols-2">
            @foreach ($latest as $key => $release)
                <x-changelog.latest :type="$key" :release="$release" />
            @endforeach
        </div>

        <x-card as="form" method="GET" action="{{ route('changelog') }}" role="search" class="flex flex-col gap-3 text-xs sm:flex-row sm:items-end">
            @if ($type !== '')<input type="hidden" name="type" value="{{ $type }}">@endif
            <div>
                <span class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-muted" id="cl-category">Categoria</span>
                <nav class="flex flex-wrap gap-1" aria-labelledby="cl-category">
                    <a href="{{ route('changelog', ['search' => $search ?: null]) }}" @class(['cl-tab', 'is-active' => $type === '']) @if ($type === '') aria-current="page" @endif>
                        <x-icon name="layers" class="w-3.5 h-3.5" />Todas
                    </a>
                    @foreach ($types as $key => [$label, $icon, $description])
                        <a href="{{ route('changelog', ['type' => $key, 'search' => $search ?: null]) }}" title="{{ $description }}" @class(['cl-tab', 'is-active' => $type === $key]) @if ($type === $key) aria-current="page" @endif>
                            <x-icon :name="$icon" class="w-3.5 h-3.5" />{{ $label }}
                        </a>
                    @endforeach
                </nav>
            </div>
            <div class="min-w-0 flex-1">
                <label for="cl-search" class="mb-1 block text-[10px] font-bold uppercase tracking-wide text-muted">Buscar</label>
                <div class="flex gap-1.5">
                    <x-input type="search" id="cl-search" name="search" :value="$search" maxlength="60" placeholder="Alteração ou versão..." class="min-w-0 flex-1" />
                    <x-button size="sm" icon="search" aria-label="Buscar" />
                </div>
            </div>
        </x-card>
    </x-panel>

    <x-panel :title="($type !== '' ? $types[$type][0] : 'Todas').' — '.number_format($releases->total(), 0, ',', '.').' '.($releases->total() === 1 ? 'atualização' : 'atualizações')" icon="list">
        @if ($search !== '')
            <p class="mb-2 text-xs">
                Resultados para <strong>“{{ $search }}”</strong>.
                <a href="{{ route('changelog', ['type' => $type ?: null]) }}" class="rt-link">Limpar busca</a>
            </p>
        @endif

        @if ($releases->isEmpty())
            <x-alert type="info">{{ $search !== '' ? 'Nenhuma atualização encontrada para essa busca.' : 'Nenhuma atualização publicada ainda.' }}</x-alert>
        @else
            <div class="space-y-3">
                @foreach ($releases as $release)
                    <x-changelog.release :release="$release" :latest="in_array($release->id, $latestIds, true)" />
                @endforeach
            </div>
            <x-pagination :paginator="$releases" label="atualizações" />
        @endif
    </x-panel>
@endsection
