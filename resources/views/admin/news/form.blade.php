@extends('layouts.admin')

@section('title', $news->exists ? 'Editar notícia' : 'Nova notícia')

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
@endphp

@section('header')
    <x-admin.page-header :title="$news->exists ? $news->title : 'Nova notícia'" :crumbs="['Conteúdo' => null, 'Notícias' => route('admin.news')]">
        @if ($news->exists)
            <x-slot:badges><x-badge :variant="$news->statusVariant()" soft>{{ $news->statusLabel() }}</x-badge></x-slot:badges>
        @endif
        <x-slot:actions>
            @if ($news->exists && $news->type === 'article')
                <x-button variant="secondary" size="sm" :href="route('admin.news.preview', $news)" icon="eye" target="_blank">Pré-visualizar</x-button>
                @if ($news->status() === 'published')
                    <x-button variant="secondary" size="sm" :href="url($news->url())" icon="external-link" target="_blank">Ver no site</x-button>
                @endif
            @endif
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <form method="POST" action="{{ $news->exists ? route('admin.news.update', $news) : route('admin.news.store') }}" class="space-y-4">
        @csrf
        @if ($news->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card title="Conteúdo" icon="pen-line">
                <div class="space-y-3">
                    <x-field name="title" label="Título" :value="$news->title" maxlength="150" mark="required" required />
                    <x-textarea name="summary" label="Resumo" :value="$news->summary" rows="3" maxlength="2000"
                        hint="Texto da lista de Últimas Atualizações e das dicas do client. Obrigatório nesses dois tipos." />
                    <x-textarea name="body" label="Texto da notícia" :value="$news->body" rows="16" class="font-mono text-[11px]">
                        <x-slot:hint>Obrigatório em notícias completas. Aceita texto simples (deixe uma linha em branco entre os parágrafos) ou HTML, que aparece no site do jeito que foi escrito.</x-slot:hint>
                    </x-textarea>
                </div>
            </x-admin.card>

            <div class="space-y-4">
                <x-admin.card title="Publicação" icon="calendar-clock">
                    <div class="space-y-3">
                        <x-form-select name="status" label="Situação" :options="['draft' => 'Rascunho (não aparece no site)', 'published' => 'Publicada']" :selected="$news->published_at ? 'published' : 'draft'" />
                        <x-field name="published_at" type="datetime-local" label="Data de publicação" :value="$local($news->published_at)"
                            hint="Vazia = agora. Uma data futura deixa a notícia agendada." />
                        <x-field name="expires_at" type="datetime-local" label="Fim da exibição" :value="$local($news->expires_at)" mark="optional"
                            hint="Usado nas dicas do client." />
                    </div>
                </x-admin.card>

                <x-admin.card title="Organização" icon="tags">
                    <div class="space-y-3">
                        <x-form-select name="type" label="Tipo" :options="$types" :selected="$news->type" />
                        <x-form-select name="category" label="Categoria" :options="$categories" :selected="$news->category" hint="Define o ícone da notícia." />
                        <x-field name="slug" label="Endereço" :value="$news->slug" maxlength="160" mark="optional"
                            hint="Parte final do link (/news/endereco). Vazio = gerado a partir do título." />
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $news->exists ? 'Salvar alterações' : 'Criar notícia' }}</x-button>
            <x-button variant="secondary" :href="route('admin.news')">Cancelar</x-button>
            @if ($news->exists)
                <x-button variant="danger" size="sm" icon="trash-2" form="delete-news" class="ml-auto">Excluir</x-button>
            @endif
        </div>
    </form>

    @if ($news->exists)
        <form id="delete-news" method="POST" action="{{ route('admin.news.destroy', $news) }}" data-confirm="Excluir a notícia &quot;{{ $news->title }}&quot;? Não dá para desfazer.">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection
