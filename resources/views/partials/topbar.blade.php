{{-- Barra superior (topbar.png): Discord, Instagram, Download, online e idiomas --}}
<div class="tb-topbar">
    <div class="tb-topbarContent">
        <a href="{{ config('ot.links.discord') }}" target="_blank" rel="noopener noreferrer" class="tb-topbarLink" aria-label="Discord">
            <x-icon name="discord" class="w-4 h-4" /><span class="tb-labelHideOnMobile">Discord</span>
        </a>
        <a href="{{ config('ot.links.instagram') }}" target="_blank" rel="noopener noreferrer" class="tb-topbarLink" aria-label="Instagram">
            <x-icon name="instagram" class="w-4 h-4" /><span class="tb-labelHideOnMobile">Instagram</span>
        </a>
        <a href="{{ config('ot.links.download') }}" class="tb-topbarLink tb-hideOnMobile">
            <x-icon name="download" class="w-4 h-4" /><span>Download</span>
        </a>
        <div class="tb-separator tb-hideOnMobile"></div>
        <a href="/worlds" class="tb-onlineCount">
            <x-icon name="users" class="w-4 h-4 text-[#4ade80]" />
            <span class="tb-onlineNumber">{{ ($server['online'] ?? null) !== null ? $server['online'] : '—' }}</span>
            <span class="tb-onlineLabel tb-labelHideOnMobile">Online</span>
        </a>
        <div class="tb-separator tb-hideOnMobile"></div>
        <div class="flex items-center gap-0.5" data-lang>
            @foreach (['en' => 'English', 'pt' => 'Português', 'es' => 'Español'] as $code => $label)
                <button type="button" aria-label="{{ $label }}" title="{{ $label }}"
                    class="px-1 py-0.5 rounded transition-colors {{ $code === 'pt' ? 'bg-[var(--color-accent)] ring-1 ring-white/30' : 'opacity-60 hover:opacity-100' }} {{ $code !== 'pt' ? 'hidden sm:block' : '' }}">
                    <x-flag :code="$code" />
                </button>
            @endforeach
        </div>
    </div>
</div>
