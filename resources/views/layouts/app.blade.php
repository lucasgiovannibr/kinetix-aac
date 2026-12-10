<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Notícias e Atualizações') | {{ config('ot.name') }}</title>
    <meta name="description" content="@yield('description', config('ot.name').' — últimas notícias e atualizações do servidor.')">
    <link rel="icon" href="/images/brand/icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased">
<div class="min-h-screen relative" style="background-image:url('/images/layout/background/background-artwork.webp');background-size:cover;background-position:top center;background-attachment:fixed">
    <div class="dark-overlay fixed inset-0 pointer-events-none z-0 transition-colors duration-300"></div>

    <div class="min-h-screen flex flex-col relative z-10">
        @include('partials.mobile-header')

        {{-- Logo (desktop) / espaçador do header fixo (mobile) --}}
        <div class="hidden lg:block h-44">
            <div class="py-6 flex justify-center">
                <a href="{{ route('home') }}"><img src="/images/layout/header/logo.webp" alt="{{ config('ot.name') }}" width="300" height="133" class="h-32 w-auto site-logo transition-[filter] duration-300"></a>
            </div>
        </div>
        <div class="h-[72px] lg:hidden"></div>

        <div class="w-full max-w-[1280px] mx-auto px-3 flex-1">
            <div class="flex gap-3">
                <div class="hidden lg:block w-[226px] shrink-0">@include('partials.sidebar-left')</div>

                <div class="flex-1 min-w-0">
                    @if ($siteNotices)
                        <div class="mb-3 space-y-2" aria-label="Avisos do servidor">
                            @foreach ($siteNotices as $notice)
                                <x-site-notice :notice="$notice" />
                            @endforeach
                        </div>
                    @endif
                    @include('partials.topbar')
                    <main>
                        <div class="space-y-3">
                            @yield('content')
                        </div>
                    </main>
                </div>

                <div class="hidden lg:block w-[226px] shrink-0">@include('partials.sidebar-right')</div>
            </div>
        </div>

        @include('partials.footer')
    </div>
</div>
@include('partials.cookie-banner')
<x-modal.dialogs />
<x-toast.stack />
</body>
</html>
