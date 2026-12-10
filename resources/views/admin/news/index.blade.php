@extends('layouts.admin')

@section('title', 'Notícias')

@php
    $newLabel = ['article' => 'Nova notícia', 'ticker' => 'Nova atualização', 'hint' => 'Nova dica'][$newType];
    $empty = [
        '' => 'Nenhuma publicação encontrada com esses filtros.',
        'article' => 'Nenhuma notícia encontrada com esses filtros.',
        'ticker' => 'Nenhuma atualização rápida encontrada com esses filtros.',
        'hint' => 'Nenhuma dica do client encontrada com esses filtros.',
        'compendium' => 'Nada no Compendium com esses filtros. Escolha uma categoria do Compendium ao editar uma notícia.',
    ][$tab];
@endphp

@section('header')
    <x-admin.page-header title="Notícias" :crumbs="['Conteúdo' => null]" description="Notícias completas, atualizações rápidas, dicas e o Compendium do client.">
        <x-slot:actions>
            <x-button variant="success" size="sm" :href="route('admin.news.create', ['type' => $newType])" icon="plus">{{ $newLabel }}</x-button>
        </x-slot:actions>
        <x-slot:tabs><x-admin.tabs :tabs="$tabs" :current="$tab" label="Tipos de publicação" /></x-slot:tabs>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.news', array_filter(['type' => $tab, 'search' => $search]))" :active="$status === ''" :count="$counts['']">Todas</x-admin.chip>
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.news', array_filter(['type' => $tab, 'status' => $key, 'search' => $search]))" :active="$status === $key" :count="$counts[$key]">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <x-admin.search :action="route('admin.news')" :value="$search" placeholder="Título ou resumo" :keep="['type' => $tab, 'status' => $status]" />
        </x-slot:actions>

        @if ($news->isEmpty())
            <x-admin.empty icon="newspaper">{{ $empty }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Publicação</th>
                        <th>Tipo</th>
                        <th>Situação</th>
                        <th>Data</th>
                        <th class="text-right"><span class="sr-only">Ações</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($news as $item)
                        <tr data-href="{{ route('admin.news.edit', $item) }}" class="cursor-pointer">
                            <td class="max-w-lg whitespace-normal">
                                <a href="{{ route('admin.news.edit', $item) }}" class="rt-link font-semibold">{{ $item->title }}</a>
                                <span class="block truncate text-[11px] text-muted">{{ $item->excerpt() ?: '—' }}</span>
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1">
                                    <x-badge :variant="$item->typeVariant()" soft :icon="$item->typeIcon()">{{ $item->typeLabel() }}</x-badge>
                                    @if ($item->compendium)<x-badge variant="neutral" soft icon="book-open" title="Compendium: {{ $item->compendiumLabel() }}">Compendium</x-badge>@endif
                                </div>
                                @if ($item->type !== 'hint')<span class="mt-0.5 block text-[10px] text-muted">{{ $item->categoryLabel() }}</span>@endif
                            </td>
                            <td>
                                @if ($item->status() === 'published' && $item->isExpired())
                                    <x-badge variant="neutral" soft>Expirada</x-badge>
                                @else
                                    <x-badge :variant="$item->statusVariant()" soft>{{ $item->statusLabel() }}</x-badge>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-[11px]">
                                @if ($item->published_at)
                                    <span class="block">{{ $item->published_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                                    <span class="block text-muted">{{ $item->published_at->locale('pt_BR')->diffForHumans() }}</span>
                                @else
                                    <span class="text-muted">Sem data</span>
                                @endif
                                @if ($item->expires_at)
                                    <span class="block text-muted">Até {{ $item->expires_at->setTimezone(config('app.timezone'))->format('d/m/Y') }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1">
                                    @if ($item->type === 'article')
                                        @if ($item->status() === 'published')
                                            <x-button variant="secondary" size="sm" :href="url($item->url())" icon="external-link" target="_blank" aria-label="Ver {{ $item->title }} no site" title="Ver no site" />
                                        @else
                                            <x-button variant="secondary" size="sm" :href="route('admin.news.preview', $item)" icon="eye" target="_blank" aria-label="Pré-visualizar {{ $item->title }}" title="Pré-visualizar" />
                                        @endif
                                    @endif
                                    <x-button size="sm" :href="route('admin.news.edit', $item)" icon="pencil" aria-label="Editar {{ $item->title }}" title="Editar" />
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($news->hasPages())
            <x-slot:footer><x-pagination :paginator="$news" label="publicações" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
