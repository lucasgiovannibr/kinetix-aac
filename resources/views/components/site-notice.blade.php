@props(['notice', 'preview' => false])
{{--
    Props:
    notice: aviso pronto para tela (App\Models\SiteNotice::toDisplay() ou um item de SiteNotice::visible())
    preview: true no painel da equipe (o botão de fechar aparece mas não fecha nada)

    Faixa de aviso do topo do site (manutenção, evento, problema). Os layouts do site já mostram os avisos no ar;
    no painel é a prévia. Fechar grava a chave no cookie "dismissed_notices" (app.js) e o servidor deixa de mandar o aviso.

    <x-site-notice :notice="$notice" />
    <x-site-notice :notice="$siteNotice->toDisplay()" preview />
--}}
<x-alert :type="$notice['alert']" :icon="$notice['icon']" data-site-notice="{{ $notice['key'] }}" {{ $attributes->class(['rt-site-notice', 'rt-site-notice-'.$notice['type']]) }}>
    <div class="rt-site-notice-body">
        <p class="rt-site-notice-text">
            {{ $notice['message'] }}
            @if ($notice['link_url'])
                <a href="{{ $notice['link_url'] }}" class="rt-site-notice-link" @if (str_starts_with($notice['link_url'], 'http')) target="_blank" rel="noopener" @endif>{{ $notice['link_label'] }}</a>
            @endif
        </p>
        @if ($notice['dismissible'])
            <button type="button" class="rt-site-notice-x" aria-label="Fechar aviso" data-tooltip="Fechar aviso"
                @unless ($preview) data-notice-dismiss="{{ $notice['key'] }}" @endunless><x-icon name="x" class="h-3.5 w-3.5" /></button>
        @endif
    </div>
</x-alert>
