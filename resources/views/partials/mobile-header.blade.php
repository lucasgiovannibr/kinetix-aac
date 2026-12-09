{{-- Cabeçalho fixo (só < lg) + gaveta com o menu --}}
<header class="lg:hidden fixed top-0 left-0 right-0 z-50 bg-gradient-to-b from-[var(--box-header-from)] to-[var(--box-header-to)] border-b border-[var(--box-header-border)] shadow-lg">
    <div class="flex items-center justify-between px-3 py-2">
        <button type="button" data-drawer-open aria-label="Abrir menu" class="w-10 h-10 flex items-center justify-center rounded bg-[var(--box-bg)] border border-[var(--box-border)] text-[var(--box-header-text)] hover:bg-[var(--hover-bg)] transition-colors">
            <x-icon name="menu" class="w-5 h-5" />
        </button>
        <a href="/" class="flex-shrink-0"><img src="/images/layout/header/logo.webp" alt="{{ config('ot.name') }}" width="94" height="42" class="h-10 w-auto site-logo"></a>
        <div class="flex items-center gap-2">
            <div class="flex items-center gap-1">
                @foreach ([['boss', 'Boss', 'skull'], ['creature', 'Creature', 'swords']] as [$key, $label, $ico])
                    <div class="relative w-10 h-10 rounded border-2 border-[#3b5068] overflow-visible" title="Boosted {{ $label }}: {{ $server[$key]['boostname'] ?? '—' }}">
                        <div class="absolute -top-1.5 left-1/2 -translate-x-1/2 w-4 h-4 rounded-full bg-[#3b5068] flex items-center justify-center z-10 text-[#f0e6d2]"><x-icon :name="$ico" class="w-2.5 h-2.5" /></div>
                    </div>
                @endforeach
            </div>
            <a href="{{ auth()->check() ? '/account' : '/login' }}" aria-label="{{ auth()->check() ? 'Minha Conta' : 'Login' }}" class="w-10 h-10 flex items-center justify-center rounded bg-[var(--box-bg)] border border-[var(--box-border)] text-[var(--box-header-text)] hover:bg-[var(--hover-bg)] transition-colors">
                <x-icon name="user" class="w-5 h-5" />
            </a>
        </div>
    </div>
</header>

<div data-drawer class="lg:hidden fixed inset-0 z-[60] hidden">
    <div data-drawer-close class="absolute inset-0 bg-black/60"></div>
    <div class="absolute left-0 top-0 bottom-0 w-[250px] max-w-[85vw] overflow-y-auto p-3 pt-4 shadow-2xl" style="background:url('/images/layout/background/background-artwork.webp') left top/cover">

        <button type="button" data-drawer-close aria-label="Fechar menu" class="mb-3 ml-auto flex w-8 h-8 items-center justify-center rounded text-white/80 hover:text-white"><x-icon name="x" class="w-5 h-5" /></button>
        @include('partials.sidebar-left')
    </div>
</div>
