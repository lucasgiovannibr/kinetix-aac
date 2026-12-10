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
                <x-admin.sidebar :groups="$adminMenu" :member="$staffMember" />
            </div>
        </div>

        <div class="rt-admin-main">
            <header class="rt-admin-topbar">
                <x-button variant="secondary" size="sm" type="button" icon="menu" data-drawer-open aria-label="Abrir menu" class="lg:hidden" />
                <span class="min-w-0 flex-1 truncate text-[11px] text-on-dark/70 lg:invisible">
                    @isset($staffMember) {{ $staffMember->account?->name }} · {{ $staffMember->role->label() }} @endisset
                </span>
                <x-button variant="secondary" size="sm" :href="route('home')" icon="external-link" aria-label="Ver o site"><span class="hidden sm:inline">Ver site</span></x-button>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-button variant="danger" size="sm" icon="log-out" aria-label="Sair"><span class="hidden sm:inline">Sair</span></x-button>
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
</body>
</html>
