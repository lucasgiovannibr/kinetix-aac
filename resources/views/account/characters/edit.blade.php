@extends('layouts.app')

@section('title', 'Editar Personagem')

@section('content')
    <x-status />

    <x-panel title="Editar Personagem" icon="settings">
        <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>

        <x-card class="mb-4">
            <x-table variant="info">
                <tbody>
                    <tr><th><x-icon name="user" class="w-3 h-3" />Nome</th><td class="font-semibold text-link">{{ $character->name }}</td></tr>
                    <tr><th><x-icon name="award" class="w-3 h-3" />Vocação</th><td>{{ $character->vocation_name }}</td></tr>
                    <tr><th><x-icon name="zap" class="w-3 h-3" />Level</th><td>{{ $character->level }}</td></tr>
                    <tr><th><x-icon name="users" class="w-3 h-3" />Sexo</th><td>{{ (int) $character->sex === 0 ? 'Feminino' : 'Masculino' }}</td></tr>
                    <tr><th><x-icon name="book-open" class="w-3 h-3" />Mundo</th><td>{{ config('ot.client.world_name') }}</td></tr>
                    <tr><th><x-icon name="eye" class="w-3 h-3" />Status</th>
                        <td>{!! $online ? '<span class="font-semibold text-success">Online</span>' : '<span class="text-danger">Offline</span>' !!}</td></tr>
                </tbody>
            </x-table>
        </x-card>

        <form method="POST" action="{{ route('account.characters.update', $character->id) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <x-textarea name="comment" label="Comentário" icon="newspaper" :value="$character->comment" maxlength="255" placeholder="Aparece na página pública do personagem." hint="Até 255 caracteres." />

            <div class="pt-2 border-t border-line space-y-3">
                <x-checkbox name="main" unchecked="0" :checked="old('main', $option?->main)" hint="Aparece primeiro na lista de personagens do client."><strong>Personagem principal</strong></x-checkbox>
                <x-checkbox name="hidden" unchecked="0" :checked="old('hidden', $option?->hidden)" hint='Some da lista do client quando "Show Hidden Characters" estiver desmarcado.'><strong>Ocultar personagem</strong></x-checkbox>
            </div>

            <div class="flex justify-center">
                <x-button size="lg" icon="key-round">Salvar Alterações</x-button>
            </div>
        </form>
    </x-panel>

    <x-panel title="Excluir Personagem" icon="file-warning">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <p>Agende a exclusão de <strong>{{ $character->name }}</strong>. Dá para cancelar até a data da exclusão.</p>
            <x-button variant="danger" size="sm" icon="file-warning" :href="route('account.characters.delete', $character->id)">Excluir personagem</x-button>
        </div>
    </x-panel>
@endsection
