@props(['groups' => [], 'url'])
{{--
    Props:
    groups: menu montado por App\Support\AdminMenu::for() (as páginas que a pessoa pode abrir)
    url: rota que devolve os resultados em JSON (route('admin.search'))

    Busca rápida do painel: Ctrl+K (ou ⌘K) em qualquer tela, ou um botão com data-modal-open="#admin-command".
    As páginas do menu filtram na hora, no navegador; contas, personagens, tickets e pedidos vêm do servidor
    (App\Support\AdminSearch). ↑/↓ escolhem, Enter abre, Esc fecha. Lógica em app.js ("Busca rápida").
    Ícones dos resultados do servidor saem dos <template data-command-icon> abaixo: ícone novo em
    AdminSearch → acrescente o nome em $remoteIcons.

    <x-admin.command :groups="$adminMenu" :url="route('admin.search')" />
--}}
@php
    $remoteIcons = ['user', 'swords', 'life-buoy', 'receipt', 'user-search', 'package-search'];
@endphp
<x-modal id="admin-command" title="Busca rápida" icon="search" size="lg" data-command data-command-url="{{ $url }}" {{ $attributes->class('rt-command') }}>
    <x-input type="search" data-command-input placeholder="Página, conta, personagem, e-mail, #ticket ou nº do pedido" aria-label="Buscar no painel"
        autocomplete="off" spellcheck="false" autofocus role="combobox" aria-expanded="true" aria-controls="admin-command-list" class="w-full" />

    <div id="admin-command-list" role="listbox" aria-label="Resultados" class="rt-command-list">
        <div data-command-pages>
            <p class="rt-command-group" data-command-group-title>Páginas</p>
            @foreach ($groups as $group => $items)
                @foreach ($items as $item)
                    @if ($item['href'] !== null)
                        <a href="{{ $item['href'] }}" class="rt-command-item" role="option" data-command-page
                            data-command-text="{{ mb_strtolower($item['label'].' '.$group) }}">
                            <x-icon :name="$item['icon']" class="rt-command-icon" />
                            <span class="rt-command-label">{{ $item['label'] }}</span>
                            <span class="rt-command-hint">{{ $group }}</span>
                        </a>
                    @endif
                @endforeach
            @endforeach
        </div>
        <div data-command-remote aria-live="polite"></div>
        <p class="rt-command-status" data-command-status hidden></p>
    </div>

    @foreach ($remoteIcons as $name)
        <template data-command-icon="{{ $name }}"><x-icon :name="$name" class="rt-command-icon" /></template>
    @endforeach

    <x-slot:footer>
        <p class="rt-command-keys"><kbd>↑</kbd><kbd>↓</kbd> escolher <kbd>Enter</kbd> abrir <kbd>Esc</kbd> fechar</p>
    </x-slot:footer>
</x-modal>
