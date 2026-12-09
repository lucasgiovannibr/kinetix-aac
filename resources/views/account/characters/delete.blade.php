@extends('layouts.app')

@section('title', 'Excluir Personagem')

@section('content')
    <x-panel title="Excluir Personagem" icon="file-warning">
        <a href="{{ route('account') }}" class="rt-link mb-3 inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Voltar para Conta</a>

        @if ($scheduled)
            <x-card class="mb-3 text-xs">
                <p><strong>{{ $character->name }}</strong> já está agendado para exclusão em <strong>{{ $scheduled->delete_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</strong>.</p>
                <form method="POST" action="{{ route('account.characters.delete.cancel', $character->id) }}" class="mt-2">
                    @csrf
                    <x-button size="sm">Cancelar exclusão</x-button>
                </form>
            </x-card>
        @else
            <x-alert type="warning" icon="file-warning" title="Aviso" class="mb-3 text-[11px]"><p>Você está prestes a agendar <strong>{{ $character->name }}</strong> para exclusão. O personagem será excluído permanentemente após o período de espera{{ $days > 0 ? " de {$days} ".($days === 1 ? 'dia' : 'dias') : '' }}. Você pode cancelar esta operação antes da data de exclusão.</p></x-alert>

            <form method="POST" action="{{ route('account.characters.destroy', $character->id) }}">
                @csrf
                @method('DELETE')
                <x-table variant="info">
                    <tbody>
                        <tr><th>Personagem</th><td>{{ $character->name }}</td></tr>
                        <tr>
                            <th><label for="password" class="inline-flex items-center gap-1"><x-icon name="lock" class="w-3 h-3" />Senha:</label></th>
                            <td>
                                <input id="password" type="password" name="password" autocomplete="current-password" required class="rt-input py-1 max-w-xs" placeholder="Digite a senha da sua conta">
                                @error('password')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                            </td>
                        </tr>
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-center gap-2">
                    <x-button variant="danger" size="sm" icon="file-warning">Excluir personagem</x-button>
                    <x-button variant="secondary" size="sm" :href="route('account')">Voltar</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
