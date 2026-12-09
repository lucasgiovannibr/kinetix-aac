<footer class="bg-gradient-to-b from-[var(--box-header-from)] to-[var(--box-header-to)] border-t border-[var(--box-header-border)] mt-4">
    <div class="max-w-[1280px] mx-auto px-3 py-5">
        <button type="button" data-footer-toggle aria-expanded="false" aria-controls="footer-sitemap" class="sm:hidden flex w-full items-center justify-between text-white/90 text-[11px] font-semibold uppercase tracking-wide py-1">
            Mapa do site <x-icon name="chevron-down" class="w-3.5 h-3.5" />
        </button>
        <nav id="footer-sitemap" aria-label="Mapa do site" class="hidden sm:grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-x-4 gap-y-5 mt-3 sm:mt-0">
            @foreach (config('ot.menu') as $section => $items)
                <div>
                    <div class="text-white/90 text-[11px] font-semibold uppercase tracking-wide mb-2">{{ $section }}</div>
                    <ul class="space-y-1">
                        @foreach ($items as $item)
                            @continue($item['auth'] ?? false)
                            <li><a href="{{ $item['href'] }}" class="text-white/60 hover:text-white text-xs transition-colors" @if ($item['external'] ?? false) target="_blank" rel="noopener noreferrer" @endif>{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>
        <div class="mt-5 pt-3 border-t border-white/10 flex items-center justify-between text-white/70 text-xs">
            <span class="flex items-center gap-3">{{ config('ot.name') }} {{ date('Y') }} ©
                <button type="button" data-cookie-prefs class="text-white/60 hover:text-white underline-offset-2 hover:underline">Preferências de cookies</button>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="relative flex h-1.5 w-1.5"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span><span class="relative inline-flex rounded-full h-1.5 w-1.5 bg-green-500"></span></span>
                <span>{{ ($server['online'] ?? null) !== null ? $server['online'] : '—' }} online</span>
            </span>
        </div>
    </div>
</footer>
