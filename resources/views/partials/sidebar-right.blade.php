@php
    $cd = config('ot.countdown');
    $target = $cd['ends_at'] ? \Illuminate\Support\Carbon::parse($cd['ends_at']) : null;
    $left = $target ? max(0, now()->diffInSeconds($target, false)) : 0;
@endphp
<aside class="w-[226px] flex-shrink-0 space-y-3">
    @if ($target && $left > 0)
    {{-- Contagem regressiva --}}
    <a href="/register" data-countdown="{{ $target->toIso8601String() }}"
       class="countdown-box block relative rounded overflow-hidden shadow-[0_0_20px_rgba(251,191,36,0.3),0_0_40px_rgba(59,130,246,0.2)] border-2 border-amber-500/70 cursor-pointer transition-transform hover:scale-[1.02] hover:shadow-[0_0_30px_rgba(251,191,36,0.5),0_0_60px_rgba(59,130,246,0.3)]">
        <div class="absolute inset-0 bg-gradient-to-b from-[#1a1f2e] via-[#0f1420] to-[#0a0d14]"></div>
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            @for ($i = 1; $i <= 8; $i++)<div class="countdown-particle countdown-particle-{{ $i }}"></div>@endfor
            @for ($i = 1; $i <= 3; $i++)<div class="countdown-lightning countdown-lightning-{{ $i }}"></div>@endfor
            <div class="absolute top-1/2 left-1/4 w-16 h-16 bg-amber-500/20 rounded-full blur-2xl animate-pulse"></div>
            <div class="absolute top-1/3 right-1/4 w-12 h-12 bg-blue-500/20 rounded-full blur-2xl animate-pulse" style="animation-delay:.5s"></div>
            <div class="absolute bottom-1/4 left-1/2 w-10 h-10 bg-amber-400/15 rounded-full blur-xl animate-pulse" style="animation-delay:1s"></div>
        </div>
        <div class="absolute inset-0 rounded border-2 border-transparent countdown-border-glow pointer-events-none"></div>
        <div class="relative bg-gradient-to-b from-amber-600/95 to-amber-700/95 px-3 py-1.5 border-b border-amber-400/60 overflow-hidden">
            <div class="absolute inset-0 -translate-x-full countdown-shimmer bg-gradient-to-r from-transparent via-white/25 to-transparent"></div>
            <div class="absolute -top-2 left-1/2 -translate-x-1/2 w-24 h-4 bg-amber-400/40 rounded-full blur-md"></div>
            <h3 class="relative font-bold text-amber-100 text-xs uppercase tracking-wider text-center drop-shadow-[0_2px_4px_rgba(0,0,0,0.5)] panel-header-text">{{ $cd['title'] }}</h3>
        </div>
        <div class="relative p-4 text-center">
            <div class="relative flex items-center justify-center gap-1 font-mono text-2xl font-bold text-white">
                @foreach (['d' => 'dias', 'h' => 'hrs', 'm' => 'mins', 's' => 'segs'] as $unit => $label)
                    @if (! $loop->first)<span class="text-amber-400 countdown-pulse-fast mb-3 countdown-text-glow">:</span>@endif
                    <div class="flex flex-col items-center">
                        <span class="tabular-nums countdown-text-glow {{ $unit === 's' ? 'countdown-pulse-subtle' : '' }}" data-cd="{{ $unit }}">--</span>
                        <span class="text-[8px] text-amber-300/90 uppercase tracking-wide font-sans">{{ $label }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </a>
    @endif

    {{-- Webshop --}}
    <div class="webshop-widget relative overflow-hidden">
        <div class="webshop-header relative" style="background-image:url('/images/ui/premium-box/header.png');background-size:100% 100%;background-repeat:no-repeat;aspect-ratio:1684/275">
            <h3 class="absolute inset-0 flex items-center justify-center text-sm uppercase tracking-wider text-center"
                style="font-family:var(--font-medieval);font-weight:700;color:rgb(255,224,102);text-shadow:rgba(0,0,0,.8) 1px 1px 2px,rgba(255,200,0,.4) 0 0 8px">✦ Webshop ✦</h3>
        </div>
        <div class="relative" style="z-index:2;margin-top:-2px">
            <div class="absolute inset-0 rounded-sm overflow-hidden" style="z-index:0">
                <img src="/images/shop/sidebox.gif" alt="" loading="lazy" class="absolute inset-0 w-full h-full object-cover">
                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/40 to-black/20"></div>
            </div>
            <div class="relative" style="z-index:1;background-image:url('/images/ui/premium-box/content.png');background-size:100% 100%;background-repeat:no-repeat">
                <div class="relative p-4 pt-12 pb-4 text-center" style="z-index:2">
                    <p class="text-base mb-3 tracking-wide" style="font-family:var(--font-medieval);font-style:italic;font-weight:700;color:rgb(255,224,102);text-shadow:rgba(0,0,0,.9) 2px 2px 4px,rgba(0,0,0,.5) 0 0 10px">Conteúdo Exclusivo</p>
                    <a href="/shop" class="webshop-btn block w-full bg-gradient-to-b from-amber-500 via-amber-600 to-amber-700 hover:from-amber-400 hover:via-amber-500 hover:to-amber-600 text-white py-2.5 text-sm font-bold uppercase tracking-wider transition-all border-2 border-amber-400/80 hover:border-amber-300 shadow-[0_2px_8px_rgba(0,0,0,0.5),inset_0_1px_0_rgba(255,255,255,0.3)] hover:shadow-[0_0_15px_rgba(251,191,36,0.5),inset_0_1px_0_rgba(255,255,255,0.3)] rounded">Obter Rubini Coins</a>
                </div>
            </div>
        </div>
    </div>

    {{-- Boosted --}}
    <div class="boost-box">
        <div class="boost-header"><h3 class="boost-headerTitle">Boosted</h3></div>
        <div class="boost-body"><div class="boost-content"><div class="boost-creaturesContainer">
            @foreach ([['boss', 'Boss', 'skull', 'bossFrame', 'bossIcon', 'bossLabel'], ['creature', 'Creature', 'swords', 'creatureFrameBlue', 'creatureIconBlue', 'creatureLabelBlue']] as [$key, $label, $ico, $frame, $icoCls, $lblCls])
                @if (! $loop->first)<div class="boost-divider"></div>@endif
                @php $name = $server[$key]['boostname'] ?? null; @endphp
                <div class="boost-creatureCard" title="Boosted {{ $label }}: {{ $name ?? '—' }}">
                    <div class="boost-creatureFrame boost-{{ $frame }}">
                        <div class="boost-creatureIcon boost-{{ $icoCls }}"><x-icon :name="$ico" class="w-3 h-3" /></div>
                        @if ($name === null)<div class="boost-creatureSlot" style="border:0;width:100%;height:100%"></div>@endif
                    </div>
                    <p class="boost-creatureLabel boost-{{ $lblCls }}">{{ $label }}</p>
                    <p class="boost-creatureName">{{ $name ?? '—' }}</p>
                </div>
            @endforeach
        </div></div></div>
    </div>

    {{-- Discord --}}
    <div class="discord-box">
        <div class="discord-header"><h3 class="discord-headerTitle">Discord</h3></div>
        <div class="discord-body"><div class="discord-content">
            <div class="discord-glow"></div>
            <div class="discord-iconWrapper">
                <div class="discord-iconRing"></div>
                <div class="discord-iconBg"><x-icon name="discord" class="w-7 h-7 text-white drop-shadow-lg" /></div>
                <div class="discord-onlineIndicator"></div>
            </div>
            <p class="discord-subtitle">Entre na nossa comunidade!</p>
            <a href="{{ config('ot.links.discord') }}" target="_blank" rel="noopener noreferrer" class="discord-button">Entrar no Discord</a>
        </div></div>
    </div>

    {{-- Wiki --}}
    <div class="wiki-box">
        <div class="wiki-header"><h3 class="wiki-headerTitle">Wiki</h3></div>
        <div class="wiki-body"><div class="wiki-content">
            <div class="wiki-glow"></div>
            <div class="wiki-iconWrapper">
                <div class="wiki-iconRing"></div>
                <div class="wiki-iconBg"><x-icon name="book-open" class="w-6 h-6 text-white" /></div>
                <div class="wiki-sparkle">✦</div>
            </div>
            <p class="wiki-subtitle">Guias, monstros, quests e todo o conhecimento do servidor!</p>
            <a href="{{ config('ot.links.wiki') }}" target="_blank" rel="noopener noreferrer" class="wiki-button">Explorar a Wiki</a>
        </div></div>
    </div>
</aside>
