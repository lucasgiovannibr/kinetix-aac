@extends('layouts.app')

@section('title', 'Excluir Conta')

@section('content')
    <x-status />

    <x-panel title="Exclusão de Conta" icon="file-warning">
        <x-slot:actions><a href="{{ route('account.manage') }}" class="lg-back"><x-icon name="arrow-right" class="w-3 h-3 rotate-180" />Voltar</a></x-slot:actions>

        @if ($scheduled)
            <x-alert type="warning" icon="hourglass" title="Exclusão agendada" class="text-xs"><p>A sua conta será excluída em <strong>{{ $scheduled->delete_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}</strong>. Até lá você continua jogando normalmente e pode cancelar a qualquer momento.</p></x-alert>
            <form method="POST" action="{{ route('account.terminate.cancel') }}" class="mt-3 flex justify-center">
                @csrf
                <x-button icon="refresh">Cancelar exclusão</x-button>
            </form>
        @else
            <x-alert type="warning" icon="file-warning" title="Atenção: esta ação é permanente" class="mb-3 text-xs"><p>Depois de {{ $days }} {{ $days === 1 ? 'dia' : 'dias' }}, a conta e todos os personagens dela são excluídos e não podem ser recuperados. Coins, tempo VIP e itens também são perdidos, sem reembolso. Durante a espera você pode cancelar.</p></x-alert>

            <p class="mb-1 text-xs font-semibold">Personagens que serão excluídos ({{ $characters->count() }})</p>
            @if ($characters->isEmpty())
                <p class="mb-3 text-xs text-[var(--text-muted)]">Nenhum personagem.</p>
            @else
                <ul class="mb-3 flex flex-wrap gap-1.5 text-[11px]">
                    @foreach ($characters as $c)<li class="tm-chip">{{ $c->name }} <span class="text-[var(--text-muted)]">({{ $c->level }})</span></li>@endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('account.terminate') }}">
                @csrf
                <x-table variant="info">
                    <tbody>
                        <tr>
                            <th><label for="password" class="inline-flex items-center gap-1"><x-icon name="lock" class="w-3 h-3" />Senha:</label></th>
                            <td>
                                <input id="password" type="password" name="password" autocomplete="current-password" required class="rt-input py-1 max-w-xs" placeholder="Digite a senha da sua conta">
                                @error('password')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                            </td>
                        </tr>
                        <tr>
                            <th>Confirmação:</th>
                            <td>
                                <label class="flex items-start gap-2 text-xs"><input type="checkbox" name="confirm" value="1" class="rt-check mt-0.5" required>Entendo que a conta e todos os personagens serão excluídos permanentemente.</label>
                                @error('confirm')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                            </td>
                        </tr>
                    </tbody>
                </x-table>
                <div class="mt-3 flex justify-center gap-2">
                    <x-button variant="danger" icon="file-warning">Solicitar Exclusão</x-button>
                    <x-button variant="secondary" :href="route('account.manage')">Voltar</x-button>
                </div>
            </form>
        @endif
    </x-panel>
@endsection
