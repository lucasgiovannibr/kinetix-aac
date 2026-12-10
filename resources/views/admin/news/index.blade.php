@extends('layouts.admin')

@section('title', 'Notícias')

@section('header')
    <x-admin.page-header title="Notícias" :crumbs="['Conteúdo' => null]" description="Notícias completas, atualizações rápidas e dicas do client.">
        <x-slot:actions>
            <x-button variant="success" size="sm" :href="route('admin.news.create')" icon="plus">Nova notícia</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.news', ['type' => $type, 'search' => $search])" :active="$status === ''" :count="$counts['']">Todas</x-admin.chip>
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.news', ['status' => $key, 'type' => $type, 'search' => $search])" :active="$status === $key" :count="$counts[$key]">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.news') }}" role="search" class="flex flex-wrap items-center gap-1.5">
                @if ($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
                <x-select name="type" :options="$types" :selected="$type" placeholder="Todos os tipos" aria-label="Tipo" class="w-44" />
                <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Buscar pelo título" aria-label="Título" class="w-48" />
                <x-button size="sm" icon="search" class="h-[30px]" aria-label="Filtrar" />
            </form>
        </x-slot:actions>

        @if ($news->isEmpty())
            <x-admin.empty icon="newspaper">Nenhuma publicação encontrada com esses filtros.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Tipo</th>
                        <th>Situação</th>
                        <th>Publicação</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($news as $item)
                        <tr data-href="{{ route('admin.news.edit', $item) }}" class="cursor-pointer">
                            <td class="max-w-md">
                                <a href="{{ route('admin.news.edit', $item) }}" class="rt-link font-semibold">{{ $item->title }}</a>
                                @if ($item->type !== 'hint')<span class="block text-[10px] text-muted">{{ $item->categoryLabel() }}</span>@endif
                            </td>
                            <td>{{ $item->typeLabel() }}</td>
                            <td><x-badge :variant="$item->statusVariant()" soft>{{ $item->statusLabel() }}</x-badge></td>
                            <td class="whitespace-nowrap">{{ $item->published_at?->setTimezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="whitespace-nowrap text-right">
                                @if ($item->type === 'article')
                                    <x-button variant="secondary" size="sm" :href="route('admin.news.preview', $item)" icon="eye" target="_blank" aria-label="Pré-visualizar {{ $item->title }}" />
                                @endif
                                <x-button size="sm" :href="route('admin.news.edit', $item)" icon="pencil">Editar</x-button>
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
