{{-- Menu lateral em acordeão (também usado na gaveta mobile). A seção da página atual já vem aberta. --}}
@php
    $activeHref = \App\Support\MenuState::activeHref(request()->path());
@endphp
@foreach (config('ot.menu') as $section => $items)
    @php
        // 'auth': só para quem está logado; 'guest': só para visitantes (Criar Conta, Perdeu a Conta?).
        $items = array_filter($items, fn ($i) => auth()->check() ? ! ($i['guest'] ?? false) : ! ($i['auth'] ?? false));
        $sectionOpen = $activeHref !== null && collect($items)->contains(fn ($i) => $i['href'] === $activeHref);
    @endphp
    @continue($items === [])
    <div class="menu-box">
        <button type="button" class="menu-header" data-accordion aria-expanded="{{ $sectionOpen ? 'true' : 'false' }}">
            <h3 class="menu-headerTitle">{{ $section }}</h3>
            <span class="menu-headerIcon"><x-icon name="chevron-down" class="w-3.5 h-3.5" /></span>
        </button>
        <div class="menu-bodyWrapper" style="grid-template-rows: {{ $sectionOpen ? '1fr' : '0fr' }};">
            <div class="menu-bodyOverflow">
                <div class="menu-body">
                    <div class="menu-bodyTop"></div>
                    <div class="menu-bodyMiddle">
                        <nav class="menu-content">
                            @foreach ($items as $item)
                                @php $active = $item['href'] === $activeHref; @endphp
                                <a href="{{ $item['href'] }}" class="menu-menuLink {{ $active ? 'menu-menuLinkActive' : '' }}" @if ($active) aria-current="page" @endif
                                   @if ($item['external'] ?? false) target="_blank" rel="noopener noreferrer" @endif>
                                    <x-icon name="chevron-right" class="w-2.5 h-2.5" />
                                    <span>{{ $item['label'] }}</span>
                                    @isset($item['badge'])
                                        <span class="menu-badge {{ $item['badge'] === 'hot' ? 'bg-red-500' : 'bg-green-500' }}">{{ strtoupper($item['badge']) }}</span>
                                    @endisset
                                </a>
                            @endforeach
                        </nav>
                    </div>
                    <div class="menu-bodyBottom"></div>
                </div>
            </div>
        </div>
    </div>
@endforeach
