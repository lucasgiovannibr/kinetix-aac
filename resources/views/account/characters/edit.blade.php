@extends('layouts.app')

@section('title', 'Editar Personagem')

@section('content')
    <x-status />

    <x-panel title="Editar Personagem" icon="settings">
        <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>

        <x-card class="mb-4">
            <x-table variant="info">
                <tbody>
                    <tr><th><x-icon name="user" class="w-3 h-3" />Nome</th><td class="font-semibold text-[var(--text-link)]">{{ $character->name }}</td></tr>
                    <tr><th><x-icon name="award" class="w-3 h-3" />Vocação</th><td>{{ $character->vocation_name }}</td></tr>
                    <tr><th><x-icon name="zap" class="w-3 h-3" />Level</th><td>{{ $character->level }}</td></tr>
                    <tr><th><x-icon name="users" class="w-3 h-3" />Sexo</th><td>{{ (int) $character->sex === 0 ? 'Feminino' : 'Masculino' }}</td></tr>
                    <tr><th><x-icon name="book-open" class="w-3 h-3" />Mundo</th><td>{{ config('ot.client.world_name') }}</td></tr>
                    <tr><th><x-icon name="eye" class="w-3 h-3" />Status</th>
                        <td>{!! $online ? '<span class="font-semibold text-[var(--color-success)]">Online</span>' : '<span class="text-[var(--color-danger)]">Offline</span>' !!}</td></tr>
                </tbody>
            </x-table>
        </x-card>

        <form method="POST" action="{{ route('account.characters.update', $character->id) }}" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="comment" class="rt-label"><span class="flex items-center gap-1"><x-icon name="newspaper" class="w-3 h-3" />Comentário</span></label>
                <textarea id="comment" name="comment" rows="4" maxlength="255" class="rt-input resize-y" placeholder="Aparece na página pública do personagem.">{{ old('comment', $character->comment) }}</textarea>
                <p class="mt-1 text-[10px] text-[var(--text-muted)]">Até 255 caracteres.</p>
                @error('comment')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            </div>

            <div class="pt-2 border-t border-[var(--box-inner-border)] space-y-3">
                <label class="flex items-start gap-3 text-xs cursor-pointer">
                    <input type="hidden" name="main" value="0">
                    <input type="checkbox" name="main" value="1" class="rt-check" @checked(old('main', $option?->main))>
                    <span><strong>Personagem principal</strong><br><span class="text-[10px] text-[var(--text-muted)]">Aparece primeiro na lista de personagens do client.</span></span>
                </label>
                <label class="flex items-start gap-3 text-xs cursor-pointer">
                    <input type="hidden" name="hidden" value="0">
                    <input type="checkbox" name="hidden" value="1" class="rt-check" @checked(old('hidden', $option?->hidden))>
                    <span><strong>Ocultar personagem</strong><br><span class="text-[10px] text-[var(--text-muted)]">Some da lista do client quando "Show Hidden Characters" estiver desmarcado.</span></span>
                </label>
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
