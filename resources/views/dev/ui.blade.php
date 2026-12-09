@extends('layouts.app')

@section('title', 'Catálogo de Componentes')

{{-- Catálogo vivo dos componentes (só existe com APP_ENV=local). Ao criar um componente novo, adicione um exemplo aqui. --}}
@section('content')
    <x-panel title="Botões (x-button)" icon="sparkles">
        <div class="space-y-3">
            @foreach (['md', 'sm', 'lg'] as $size)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="w-8 text-[10px] text-[var(--text-muted)]">{{ $size }}</span>
                    <x-button :size="$size" type="button">Primary</x-button>
                    <x-button :size="$size" variant="secondary" type="button">Secondary</x-button>
                    <x-button :size="$size" variant="success" type="button" icon="download">Success</x-button>
                    <x-button :size="$size" variant="danger" type="button" icon="file-warning">Danger</x-button>
                    <x-button :size="$size" type="button" disabled>Disabled</x-button>
                    <x-button :size="$size" href="#" disabled>Link desativado</x-button>
                </div>
            @endforeach
            <div class="flex flex-wrap items-center gap-2">
                <x-back-link href="#">Voltar para Conta</x-back-link>
                <x-button href="#" icon-right="chevron-right">Próxima publicação</x-button>
            </div>
            <x-button block type="button">Block</x-button>
        </div>
    </x-panel>

    <x-panel title="Alertas (x-alert)" icon="info">
        <div class="space-y-2">
            <x-alert>Alterações salvas com sucesso.</x-alert>
            <x-alert type="error">O nome escolhido já está em uso.</x-alert>
            <x-alert type="error" icon="file-warning">A loja ainda não está ativa.</x-alert>
            <x-alert type="warning" icon="file-warning" title="Atenção: esta ação é permanente" class="text-xs"><p>Depois do prazo, a conta não pode ser recuperada.</p></x-alert>
            <x-alert type="info" icon="info">Você pode editar suas informações a cada 30 dias.</x-alert>
        </div>
    </x-panel>

    <x-panel title="Cards (x-card, x-stat)" icon="book-open">
        <div class="grid gap-2 sm:grid-cols-3">
            <x-card title="Título do card">Conteúdo de um card comum.</x-card>
            <x-card as="a" href="#" compact>Card clicável (compact)</x-card>
            <x-stat label="Membros" class="text-center">42</x-stat>
        </div>
    </x-panel>

    <x-panel title="Formulários (x-field, x-select)" icon="pen-line">
        <div class="grid gap-3 sm:grid-cols-2">
            <x-field name="demo_name" label="Nome do Personagem" icon="user" placeholder="Ex: Knight Hero" hint="Entre 3 e 29 letras." />
            <div>
                <label class="rt-label" for="demo_select">Status</label>
                <x-select id="demo_select" name="demo_select" :options="['open' => 'Aberto', 'closed' => 'Fechado']" placeholder="Todos os Status" />
            </div>
        </div>
    </x-panel>
@endsection
