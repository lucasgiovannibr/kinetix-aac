@props(['title', 'crumbs' => [], 'description' => null])
{{--
    Cabeçalho de página do painel: caminho, título, descrição, números (slot meta), ações (slot actions) e abas (slot tabs).
    Vai no @section('header') das páginas que usam layouts.admin.

    Props:
    title: título da página
    crumbs: caminho até a página, [rótulo => link] (link null = sem link); "Painel" já vem antes
    description: uma linha explicando a página (opcional)

    Slots: badges (selos ao lado do título), meta (<x-admin.meta>), actions (botões), tabs (<x-admin.tabs>)

    <x-admin.page-header title="Pagamentos" :crumbs="['Financeiro' => null]" description="Pedidos da loja e assinaturas.">
        <x-slot:actions><x-button size="sm" icon="download">Exportar</x-button></x-slot:actions>
    </x-admin.page-header>
--}}
<header {{ $attributes->class('rt-admin-head') }}>
    @if ($crumbs)
        <nav aria-label="Você está em" class="rt-admin-crumbs mb-1">
            <a href="{{ route('admin.dashboard') }}">Painel</a>
            @foreach ($crumbs as $label => $href)
                <x-icon name="chevron-right" class="h-3 w-3" />
                @if ($href)<a href="{{ $href }}">{{ $label }}</a>@else<span>{{ $label }}</span>@endif
            @endforeach
        </nav>
    @endif
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="rt-admin-title">{{ $title }}</h1>
                {{ $badges ?? '' }}
            </div>
            @if ($description)<p class="rt-admin-desc">{{ $description }}</p>@endif
        </div>
        @isset($actions)<div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>@endisset
    </div>
    @isset($meta)<div class="rt-admin-meta">{{ $meta }}</div>@endisset
    {{ $tabs ?? '' }}
</header>
