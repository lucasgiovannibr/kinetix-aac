<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Notícias') | {{ config('ot.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen font-sans antialiased">
<div class="mx-auto max-w-[1180px] px-3 pb-10">

    {{-- Cabeçalho / logo (texto; substituir por imagem da marca do servidor) --}}
    <header class="pt-6 pb-4 text-center">
        <a href="/news" class="inline-block">
            <span class="block font-display text-5xl font-bold tracking-[0.12em] text-gold-400 drop-shadow-[0_3px_0_rgba(0,0,0,0.7)] sm:text-6xl">
                {{ strtoupper(config('ot.name')) }}
            </span>
            <span class="mt-1 block font-display text-xs tracking-[0.4em] text-parch-300">CLIENT {{ config('ot.client_version') }}</span>
        </a>
    </header>

    {{-- Barra superior --}}
    <div class="frame mb-4 flex flex-wrap items-center justify-center gap-x-6 gap-y-1 px-4 py-2 text-xs font-semibold text-parch-200">
        <a href="{{ config('ot.links.discord') }}" class="hover:text-white">Discord</a>
        <a href="{{ config('ot.links.instagram') }}" class="hover:text-white">Instagram</a>
        <a href="{{ config('ot.links.download') }}" class="hover:text-white">Download</a>
        <span class="inline-flex items-center gap-1.5">
            <span class="size-2 rounded-full {{ ($server['db_ok'] ?? false) ? 'bg-moss-500' : 'bg-red-600' }}"></span>
            @if (($server['online'] ?? null) !== null)
                {{ number_format($server['online'], 0, ',', '.') }} Online
            @else
                Offline
            @endif
        </span>
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-[210px_minmax(0,1fr)_210px]">

        {{-- Coluna esquerda --}}
        <aside class="order-2 space-y-4 lg:order-1">
            <section class="frame">
                @auth
                    <div class="frame-head">Minha Conta</div>
                    <div class="space-y-2 p-3">
                        <p class="truncate text-center text-xs text-parch-200">{{ auth()->user()->name }}</p>
                        <a href="/account" class="btn btn-gold w-full">Minha Conta</a>
                        <form method="POST" action="/logout">
                            @csrf
                            <button class="btn btn-steel w-full">Sair</button>
                        </form>
                    </div>
                @else
                    <div class="frame-head">Entrar</div>
                    <div class="space-y-2 p-3">
                        <a href="/login" class="btn btn-steel w-full">Entrar</a>
                        <a href="/register" class="btn btn-gold w-full">Criar Conta</a>
                    </div>
                @endauth
            </section>

            <a href="{{ config('ot.links.download') }}" class="btn btn-moss w-full py-2.5">⬇ Download</a>

            @foreach (config('ot.menu') as $section => $items)
                <details class="frame group" @if ($loop->first) open @endif>
                    <summary class="frame-head flex cursor-pointer list-none items-center justify-between">
                        {{ $section }}
                        <span class="text-[10px] transition group-open:rotate-180">▾</span>
                    </summary>
                    <nav class="py-1">
                        @foreach ($items as $item)
                            <a href="{{ $item['href'] }}" class="menu-link">
                                <span>{{ $item['label'] }}</span>
                                @isset($item['badge'])
                                    <span class="rounded px-1 text-[9px] font-bold uppercase {{ $item['badge'] === 'hot' ? 'bg-ember-500 text-white' : 'bg-moss-500 text-white' }}">{{ $item['badge'] }}</span>
                                @endisset
                            </a>
                        @endforeach
                    </nav>
                </details>
            @endforeach
        </aside>

        {{-- Conteúdo --}}
        <main class="order-1 min-w-0 lg:order-2">
            @yield('content')
        </main>

        {{-- Coluna direita --}}
        <aside class="order-3 space-y-4">
            <section class="frame">
                <div class="frame-head text-center">★ Webshop ★</div>
                <div class="space-y-2 p-3 text-center">
                    <p class="text-[11px] text-parch-300">Conteúdo exclusivo</p>
                    <a href="/shop" class="btn btn-ember w-full">Obter Coins</a>
                </div>
            </section>

            <section class="frame">
                <div class="frame-head text-center">Boosted</div>
                <div class="grid grid-cols-2 divide-x divide-gold-600/30 p-3 text-center text-[11px]">
                    <div>
                        <div class="mx-auto mb-1 grid size-14 place-items-center rounded bg-ink-950/60 text-2xl">🐲</div>
                        <div class="font-semibold text-parch-200">Boss</div>
                        <div class="text-parch-300">{{ $server['boss']['boostname'] ?? '—' }}</div>
                    </div>
                    <div>
                        <div class="mx-auto mb-1 grid size-14 place-items-center rounded bg-ink-950/60 text-2xl">🐺</div>
                        <div class="font-semibold text-parch-200">Creature</div>
                        <div class="text-parch-300">{{ $server['creature']['boostname'] ?? '—' }}</div>
                    </div>
                </div>
            </section>

            <section class="frame">
                <div class="frame-head text-center">Discord</div>
                <div class="p-3">
                    <a href="{{ config('ot.links.discord') }}" class="btn btn-steel w-full">Entrar no Discord</a>
                </div>
            </section>
        </aside>
    </div>

    <footer class="mt-8 text-center text-[11px] text-parch-300/70">
        © {{ date('Y') }} {{ config('ot.name') }} · Tibia é marca registrada da CipSoft GmbH. Este servidor não é afiliado à CipSoft.
    </footer>
</div>
</body>
</html>
