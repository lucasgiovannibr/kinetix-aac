@extends('layouts.app')

@section('title', 'Entrar')

@section('content')
    <x-panel title="Entrar" icon="log-in">
        <p class="text-xs mb-4">Acesse sua conta para gerenciar seus personagens e participar da comunidade.</p>
        <x-status />

        <form method="POST" action="{{ route('login.store') }}" class="space-y-3">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-4 items-start">
                <x-field name="login" label="Conta ou e-mail" icon="mail" placeholder="sua conta ou seu@email.com" autocomplete="username" required autofocus />
                <x-field name="password" label="Senha" type="password" icon="lock" placeholder="Sua senha" autocomplete="current-password" required />
                <x-button size="lg" icon="log-in" class="md:mt-[21px]">Entrar</x-button>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a href="{{ route('password.request') }}" class="rt-link inline-flex items-center gap-1 text-[10px]"><x-icon name="key-round" class="w-3 h-3" />Esqueceu a senha?</a>
                <a href="{{ route('register') }}" class="rt-link inline-flex items-center gap-1 text-[10px]"><x-icon name="user-plus" class="w-3 h-3" />Ainda não tem conta? Criar conta</a>
            </div>
        </form>

        @php($social = array_filter(['google' => 'Entrar com Google', 'discord' => 'Entrar com Discord'], fn ($p) => \App\Models\AccountConnection::configured($p), ARRAY_FILTER_USE_KEY))
        @if ($social)
            <div class="mt-4 border-t border-line pt-3 flex flex-wrap justify-center gap-2">
                @foreach ($social as $provider => $label)
                    <x-button variant="secondary" size="sm" :href="route('connections.redirect', $provider)">{{ $label }}</x-button>
                @endforeach
            </div>
            <p class="mt-1 text-center text-[10px] text-muted">Funciona depois de vincular a conta em Minha Conta › Contas Conectadas.</p>
        @endif
    </x-panel>
@endsection
