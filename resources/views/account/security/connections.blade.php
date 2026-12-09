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
                            <x-icon name="google" class="w-5 h-5" />
                        @elseif ($provider === 'twitch')
                            <x-icon name="twitch" class="w-5 h-5" />
                        @else
                            <x-icon name="discord" class="w-5 h-5" />
                        @endif
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold">{{ $label }}</p>
                        @if ($conn)
                            <p class="flex items-center gap-1 text-[10px] text-[var(--color-success)]"><x-icon name="circle-check" class="w-3 h-3" />Conectado{{ $conn->provider_name ? ' como '.$conn->provider_name : '' }}</p>
                        @else
                            <p class="flex items-center gap-1 text-[10px] text-[var(--text-muted)]"><x-icon name="circle-x" class="w-3 h-3" />Não Conectado</p>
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
