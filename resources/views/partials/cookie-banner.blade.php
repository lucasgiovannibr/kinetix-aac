<div data-cookie-banner class="fixed bottom-0 left-0 right-0 z-50 p-4 hidden">
    <div class="max-w-4xl mx-auto bg-[var(--box-bg)] border border-[var(--box-border)] rounded-lg shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between bg-gradient-to-b from-[var(--box-header-from)] to-[var(--box-header-to)] px-4 py-2 border-b border-[var(--box-header-border)]">
            <div class="flex items-center gap-2 text-[var(--box-header-text)]">
                <x-icon name="cookie" class="w-4 h-4" />
                <h3 class="font-semibold text-sm uppercase tracking-wide panel-header-text">Política de Cookies</h3>
            </div>
            <button type="button" data-cookie-choice="essential" class="text-[var(--box-header-text)] hover:opacity-70 transition-opacity" aria-label="Fechar"><x-icon name="x" class="w-4 h-4" /></button>
        </div>
        <div class="p-4 bg-[var(--box-content-bg)]">
            <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                <p class="text-sm text-[var(--foreground)] flex-1">{{ config('ot.name') }} usa cookies essenciais para o site funcionar. Cookies de medição (analytics) e de publicidade só são usados se você clicar em "Aceitar Todos". Você pode mudar a escolha quando quiser em "Preferências de cookies", no rodapé. <a class="text-[var(--text-link)] hover:underline" href="/legal/cookies">Saiba Mais</a></p>
                <div class="flex flex-col sm:flex-row gap-2 sm:flex-shrink-0">
                    <button type="button" data-cookie-choice="essential" class="px-4 py-2 text-xs font-semibold bg-gradient-to-b from-[var(--btn-secondary-from)] via-[var(--btn-secondary-via)] to-[var(--btn-secondary-to)] hover:from-[var(--btn-secondary-hover-from)] hover:via-[var(--btn-secondary-hover-via)] hover:to-[var(--btn-secondary-hover-to)] text-[var(--btn-secondary-text)] hover:text-[var(--btn-secondary-hover-text)] transition-all border border-[var(--btn-secondary-border)] hover:border-[var(--btn-secondary-hover-border)] shadow-[inset_0_1px_0_rgba(255,255,255,0.1),inset_0_-1px_0_rgba(0,0,0,0.3),0_1px_2px_rgba(0,0,0,0.5)] rounded">Apenas Essenciais</button>
                    <button type="button" data-cookie-choice="all" class="px-4 py-2 text-xs font-semibold bg-gradient-to-b from-[var(--btn-primary-from)] via-[var(--btn-primary-via)] to-[var(--btn-primary-to)] hover:from-[var(--btn-primary-hover-from)] hover:via-[var(--btn-primary-hover-via)] hover:to-[var(--btn-primary-hover-to)] text-[var(--btn-primary-text)] hover:text-[var(--btn-primary-hover-text)] transition-all border border-[var(--btn-primary-border)] hover:border-[var(--btn-primary-hover-border)] shadow-[inset_0_1px_0_rgba(255,255,255,0.1),inset_0_-1px_0_rgba(0,0,0,0.3),0_1px_2px_rgba(0,0,0,0.5)] rounded">Aceitar Todos</button>
                </div>
            </div>
        </div>
    </div>
</div>
