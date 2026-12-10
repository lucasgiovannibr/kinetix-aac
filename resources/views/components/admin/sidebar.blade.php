@props(['groups' => []])
{{--
    Props:
    groups: menu montado por App\Support\AdminMenu::for() — [grupo => [['label', 'icon', 'href' (null = em breve), 'active', 'count']]]

    Menu lateral do painel da equipe (fundo escuro, detalhes em bronze, item ativo em azul).
    Quem está logado aparece no topo da página (layouts/admin), não aqui.

    <x-admin.sidebar :groups="$adminMenu" />
--}}
<aside {{ $attributes->class('rt-admin-sidebar') }}>
    <a href="{{ route('admin.dashboard') }}" class="rt-admin-brand">
        <img src="/images/brand/icon.png" alt="" width="36" height="36" class="h-9 w-9 shrink-0">
        <span class="min-w-0">
            <span class="rt-admin-brand-title block">Painel da Equipe</span>
            <span class="rt-admin-brand-sub block">{{ config('ot.name') }}</span>
        </span>
    </a>

    <nav aria-label="Painel da equipe" class="pb-4">
        @foreach ($groups as $group => $items)
            <p class="rt-admin-group">{{ $group }}</p>
            @foreach ($items as $item)
                @if ($item['href'] !== null)
                    <a href="{{ $item['href'] }}" class="rt-admin-link" @if ($item['active']) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" class="rt-admin-link-icon" /><span class="truncate">{{ $item['label'] }}</span>
                        @if ($item['count'] ?? null)<span class="rt-admin-count" aria-label="{{ $item['count'] }} aguardando">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</span>@endif
                    </a>
                @else
                    <a class="rt-admin-link" aria-disabled="true">
                        <x-icon :name="$item['icon']" class="rt-admin-link-icon" /><span class="truncate">{{ $item['label'] }}</span><span class="rt-admin-soon">Em breve</span>
                    </a>
                @endif
            @endforeach
        @endforeach
    </nav>

</aside>
