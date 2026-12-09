@extends('layouts.app')

@section('title', 'Twitch')

@section('content')
    <x-status />
    @error('twitch')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror

    <x-panel title="Twitch" icon="twitch">
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <p>Vincule sua conta da Twitch e inscreva seu canal no programa de parceiros.</p>
            <a href="{{ route('account') }}" class="rt-link inline-flex items-center gap-1 text-[11px]"><x-icon name="chevron-left" class="w-3 h-3" />Voltar para minha conta</a>
        </div>
    </x-panel>

    <x-panel title="Conta Twitch" icon="twitch">
        <div class="flex items-start gap-3">
            <span class="conn-logo conn-logo-twitch"><x-icon name="twitch" class="w-5 h-5" /></span>
            <div class="min-w-0 flex-1">
                @if ($connection)
                    <p class="text-sm font-bold">Twitch vinculada</p>
                    <p class="text-[11px]">Canal: <a href="https://twitch.tv/{{ rawurlencode($connection->provider_name ?? '') }}" target="_blank" rel="noopener noreferrer" class="rt-link font-semibold">{{ $connection->provider_name }}</a></p>
                @else
                    <p class="text-sm font-bold">Sua Twitch ainda não está vinculada</p>
                    <p class="text-[11px] text-[var(--text-muted)]">Vincular leva um clique e é o primeiro passo para se inscrever como parceiro.</p>
                @endif
            </div>
        </div>
        <div class="mt-3 flex flex-wrap gap-2">
            @if ($connection)
                <form method="POST" action="{{ route('account.connections.destroy', 'twitch') }}" onsubmit="return confirm('Desvincular a Twitch?')">@csrf @method('DELETE')
                    <x-button variant="danger" size="sm">Desvincular</x-button>
                </form>
            @elseif ($configured)
                <x-button size="sm" icon="twitch" :href="route('connections.redirect', ['provider' => 'twitch', 'back' => 'twitch'])">Conectar Twitch</x-button>
            @else
                <x-button size="sm" icon="twitch" disabled title="Ainda não disponível" href="#">Conectar Twitch</x-button>
            @endif
            <x-button variant="secondary" size="sm" href="#parceiros">Sou streamer</x-button>
        </div>
    </x-panel>

    <div id="parceiros">
        <x-panel :title="'Programa de Parceiros '.config('ot.name')" icon="radio">
            <p class="text-xs">Faça live do {{ config('ot.name') }} e apareça como parceiro do servidor.</p>
            <h3 class="mt-3 text-xs font-bold">Como funciona a parceria</h3>
            <ol class="mt-1 list-decimal space-y-0.5 pl-5 text-[11px]">
                <li>Conecte seu canal da Twitch aqui em cima e clique em "Inscrever meu canal".</li>
                <li>A equipe analisa o seu canal. Você acompanha o status aqui mesmo.</li>
                <li>Aprovado, seu canal passa a ser divulgado como parceiro do servidor.</li>
            </ol>
            @if (config('ot.twitch.partner_requirements'))<p class="mt-2 text-[10px] text-[var(--text-muted)]">Requisitos: {{ config('ot.twitch.partner_requirements') }}</p>@endif

            @if ($application)
                <x-card class="mt-3 text-xs">
                    Inscrição do canal <strong>{{ $application->channel }}</strong>:
                    <strong @class(['text-[var(--color-success)]' => $application->status === 'approved', 'text-[var(--color-danger)]' => $application->status === 'rejected'])>{{ \App\Models\TwitchPartnerApplication::STATUSES[$application->status] }}</strong>
                    @if ($application->note)<p class="mt-1 text-[11px]">{{ $application->note }}</p>@endif
                </x-card>
            @endif

            @if (! $open)
                <x-alert type="error" class="mt-3 text-[11px]">
                    <p class="font-semibold">As inscrições para o programa de parceiros estão encerradas no momento.</p>
                    <p class="mt-0.5">Motivo: {{ config('ot.twitch.partner_closed_reason') }}</p>
                </x-alert>
            @endif

            @if (! $application || $application->status === 'rejected')
                <form method="POST" action="{{ route('account.twitch.apply') }}" class="mt-3 flex justify-end">
                    @csrf
                    <x-button size="sm" icon="twitch" :disabled="! $open || ! $connection" :title="$connection ? null : 'Vincule a Twitch primeiro'">Inscrever meu canal</x-button>
                </form>
            @endif
        </x-panel>
    </div>
@endsection
