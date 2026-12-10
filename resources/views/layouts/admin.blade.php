<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Painel') | Painel da Equipe | {{ config('ot.name') }}</title>
    <link rel="icon" href="/images/brand/icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
<div class="relative min-h-screen" style="background-image:url('/images/layout/background/background-artwork.webp');background-size:cover;background-position:top center;background-attachment:fixed">
    <div class="dark-overlay fixed inset-0 pointer-events-none z-0"></div>

    <div class="rt-admin relative z-10">
        {{-- Menu lateral: coluna fixa a partir de lg; gaveta no celular (data-drawer, ver app.js) --}}
        <div data-drawer class="rt-admin-drawer hidden lg:block">
            <div data-drawer-close class="rt-admin-drawer-backdrop lg:hidden"></div>
            <div class="rt-admin-drawer-panel">
                <x-admin.sidebar :groups="$adminMenu" />
            </div>
        </div>

        <div class="rt-admin-main">
            <header class="rt-admin-topbar">
                <x-button variant="secondary" size="sm" type="button" icon="menu" data-drawer-open aria-label="Abrir menu" class="lg:hidden" />
                <a href="{{ route('admin.dashboard') }}" class="rt-admin-topbar-brand lg:hidden">
                    <img src="/images/brand/icon.png" alt="" width="24" height="24" class="h-6 w-6">Painel
                </a>
                <span class="flex-1"></span>
                <x-button variant="secondary" size="sm" type="button" icon="search" data-modal-open="#admin-command" aria-label="Busca rápida (Ctrl+K)" data-tooltip="Busca rápida (Ctrl+K)">
                    <span class="hidden sm:inline">Buscar</span><kbd class="rt-kbd ml-1 hidden md:inline">Ctrl K</kbd>
                </x-button>
                <x-button variant="secondary" size="sm" :href="route('home')" icon="external-link" aria-label="Ver o site"><span class="hidden sm:inline">Ver site</span></x-button>
                @isset($staffMember)
                    <div class="rt-admin-user" title="{{ $staffMember->role->label() }} · Mundos: {{ $staffMember->worldsLabel() }}">
                        <x-avatar :name="$staffMember->account?->name" tone="secondary" />
                        <span class="hidden min-w-0 sm:block">
                            <span class="rt-admin-user-name">{{ $staffMember->account?->name }}</span>
                            <span class="rt-admin-user-role">{{ $staffMember->role->label() }}</span>
                        </span>
                    </div>
                @endisset
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button variant="danger" size="sm" icon="log-out" aria-label="Sair" title="Sair" />
                </form>
            </header>

            <main class="rt-admin-content space-y-4">
                @yield('header')
                <x-status />
                @yield('content')
            </main>
        </div>
    </div>
</div>
@auth
    <x-admin.command :groups="$adminMenu" :url="route('admin.search')" />
@endauth
<x-modal.dialogs />
<x-toast.stack />
</body>
</html>
