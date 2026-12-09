@extends('layouts.app')

@section('title', 'Contas Conectadas')

@section('content')
    <x-status />
    @error('connection')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror

    <x-panel title="Contas Conectadas" icon="link">
        <div class="mb-3 flex items-center justify-between">
            <x-back-link :href="route('account')">Voltar para Conta</x-back-link>
            <a href="{{ route('account.connections') }}" class="acc-action" title="Atualizar" aria-label="Atualizar"><x-icon name="refresh" class="w-3.5 h-3.5" /></a>
        </div>

        <x-card class="mb-3 text-[11px]">Vincule suas contas sociais para facilitar o login. Você só pode vincular contas que ainda não estão conectadas.</x-card>

        <div class="space-y-2">
            @foreach (\App\Models\AccountConnection::PROVIDERS as $provider => $label)
                @php($conn = $connections[$provider] ?? null)
                <div class="mng-row">
                    <span class="conn-logo conn-logo-{{ $provider }}">
                        @if ($provider === 'google')
                            <svg viewBox="0 0 24 24" class="w-5 h-5" aria-hidden="true"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92a5.06 5.06 0 0 1-2.2 3.32v2.77h3.57c2.08-1.92 3.27-4.74 3.27-8.1z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84A11 11 0 0 0 12 23z"/><path fill="#FBBC05" d="M5.84 14.1A6.6 6.6 0 0 1 5.5 12c0-.73.13-1.44.34-2.1V7.06H2.18A11 11 0 0 0 1 12c0 1.78.43 3.45 1.18 4.94l3.66-2.84z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15A10.6 10.6 0 0 0 12 1 11 11 0 0 0 2.18 7.06l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z"/></svg>
                        @elseif ($provider === 'twitch')
                            <x-icon name="twitch" class="w-5 h-5" />
                        @else
                            <x-icon name="discord" class="w-5 h-5" />
                        @endif
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold">{{ $label }}</p>
                        @if ($conn)
                            <p class="flex items-center gap-1 text-[10px] text-[var(--color-success)]"><svg viewBox="0 0 24 24" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>Conectado{{ $conn->provider_name ? ' como '.$conn->provider_name : '' }}</p>
                        @else
                            <p class="flex items-center gap-1 text-[10px] text-[var(--text-muted)]"><svg viewBox="0 0 24 24" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/></svg>Não Conectado</p>
                        @endif
                    </div>
                    @if ($conn)
                        <form method="POST" action="{{ route('account.connections.destroy', $provider) }}">@csrf @method('DELETE')
                            <x-button variant="danger" size="sm" class="w-[100px]">Desvincular</x-button>
                        </form>
                    @elseif (\App\Models\AccountConnection::configured($provider))
                        <x-button size="sm" :href="route('connections.redirect', $provider)" class="w-[100px]">Vincular Conta</x-button>
                    @else
                        <x-button size="sm" disabled href="#" class="w-[100px]" title="Ainda não disponível">Vincular Conta</x-button>
                    @endif
                </div>
            @endforeach
        </div>
    </x-panel>
@endsection
