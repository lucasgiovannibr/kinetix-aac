@extends('layouts.admin')

@section('title', $changelog->exists ? 'Editar versão' : 'Nova versão')

@section('header')
    <x-admin.page-header :title="$changelog->exists ? $changelog->typeLabel().' '.$changelog->version : 'Nova versão'" :crumbs="['Conteúdo' => null, 'Changelog' => route('admin.changelog')]">
        @if ($changelog->exists)
            <x-slot:badges><x-badge :variant="$changelog->statusVariant()" soft>{{ $changelog->statusLabel() }}</x-badge></x-slot:badges>
        @endif
        @if ($changelog->exists && $changelog->status() === 'published')
            <x-slot:actions>
                <x-button variant="secondary" size="sm" :href="route('changelog', ['type' => $changelog->type])" icon="external-link" target="_blank">Ver no site</x-button>
            </x-slot:actions>
        @endif
    </x-admin.page-header>
@endsection

@section('content')
    <form method="POST" action="{{ $changelog->exists ? route('admin.changelog.update', $changelog) : route('admin.changelog.store') }}" class="space-y-4">
        @csrf
        @if ($changelog->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card title="Alterações" icon="list">
                <x-textarea name="entries" label="Lista de alterações" :value="$changelog->entries" rows="16" maxlength="20000" mark="required" required
                    hint="Uma alteração por linha, na ordem em que devem aparecer. Linhas vazias são ignoradas." />
            </x-admin.card>

            <div class="space-y-4">
                <x-admin.card title="Versão" icon="tag">
                    <div class="space-y-3">
                        <x-form-select name="type" label="Categoria" :options="$types" :selected="$changelog->type"
                            hint="Cliente: o programa que o jogador baixa. Servidor: o que muda no server save." />
                        <x-field name="version" label="Versão" :value="$changelog->version" maxlength="20" placeholder="v14.7" mark="required" required
                            hint="Sem o “v”, ele é colocado sozinho." />
                    </div>
                </x-admin.card>

                <x-admin.card title="Publicação" icon="calendar-clock">
                    <div class="space-y-3">
                        <x-form-select name="status" label="Situação" :options="['draft' => 'Rascunho (não aparece no site)', 'published' => 'Publicada']" :selected="$changelog->published_at ? 'published' : 'draft'" />
                        <x-field name="published_at" type="datetime-local" label="Data de publicação" :value="$changelog->published_at?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i')"
                            hint="Vazia = agora. Uma data futura deixa a versão agendada." />
                    </div>
                </x-admin.card>
            </div>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $changelog->exists ? 'Salvar alterações' : 'Criar versão' }}</x-button>
            <x-button variant="secondary" :href="route('admin.changelog')">Cancelar</x-button>
            @if ($changelog->exists)
                <x-button variant="danger" size="sm" icon="trash-2" form="delete-changelog" class="ml-auto">Excluir</x-button>
            @endif
        </div>
    </form>

    @if ($changelog->exists)
        <form id="delete-changelog" method="POST" action="{{ route('admin.changelog.destroy', $changelog) }}" data-confirm="Excluir a versão {{ $changelog->version }}? Não dá para desfazer.">
            @csrf
            @method('DELETE')
        </form>
    @endif
@endsection
