@extends('layouts.app')

@section('title', 'Editar Personagem')

@section('content')
    <x-panel title="Editar Informações do Personagem" icon="user">
        <x-status />
        <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>
        <x-alert type="info" class="mb-3">Aqui você pode ver e editar as informações do seu personagem. Se não quiser preencher um campo, apenas deixe em branco.</x-alert>

        <form method="POST" action="{{ route('account.characters.update', $character->id) }}">
            @csrf
            @method('PUT')
            <x-table variant="info">
                <tbody>
                    <tr><th class="w-40">Nome:</th><td class="font-semibold">{{ $character->name }}</td></tr>
                    <tr><th>Ocultar Conta:</th><td><x-checkbox name="hide_account" unchecked="0" :checked="old('hide_account', $option?->hide_account)">marque para ocultar as informações da sua conta</x-checkbox></td></tr>
                    <tr><th>Ocultar no Client:</th><td><x-checkbox name="hidden" unchecked="0" :checked="old('hidden', $option?->hidden)" hint='Some da lista do client quando "Show Hidden Characters" estiver desmarcado.'>marque para ocultar este personagem</x-checkbox></td></tr>
                    <tr>
                        <th class="align-top">Comentário:</th>
                        <td><x-textarea name="comment" :value="$character->comment" maxlength="255" rows="6" placeholder="Escreva um comentário sobre seu personagem..." hint="[tamanho máx.: 255 caracteres, 50 linhas (ENTERs)]" /></td>
                    </tr>
                </tbody>
            </x-table>
            <div class="mt-3 flex gap-2 border-t border-line pt-3">
                <x-button size="sm">Enviar</x-button>
                <x-button size="sm" variant="secondary" :href="route('account')">Voltar</x-button>
            </div>
        </form>
    </x-panel>

    <x-panel title="Exibir Conquistas do Personagem" icon="trophy">
        <x-alert type="info" class="mb-3">Aqui você pode selecionar até {{ $maxAchievements }} conquistas obtidas para exibir na página do seu personagem. Basta marcar a caixa ao lado das conquistas que deseja mostrar. Você também pode selecionar conquistas que completou com outros personagens desta conta.</x-alert>

        <form method="POST" action="{{ route('account.characters.achievements', $character->id) }}" data-max-checked="{{ $maxAchievements }}">
            @csrf
            @method('PUT')
            @php $selected = old('displayed_achievements', $option?->displayed_achievements ?? []); @endphp
            <p class="mb-3 text-xs"><strong data-checked-count>{{ count($selected) }}</strong>/{{ $maxAchievements }} selecionado(s)</p>
            <x-form.error name="displayed_achievements" />
            <div class="space-y-4">
                @forelse ($achievementGroups as $grade => $items)
                    <x-account.achievement-group :grade="$grade" :items="$items" :selected="$selected" />
                @empty
                    <p class="text-xs text-muted">Não foi possível ler as conquistas do servidor.</p>
                @endforelse
            </div>
            <div class="mt-4 border-t border-line pt-3">
                <x-button size="sm">Salvar Alterações</x-button>
            </div>
        </form>
    </x-panel>

@endsection
