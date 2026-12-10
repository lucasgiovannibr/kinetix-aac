@props(['groups' => [], 'member' => null])
{{--
    Props:
    groups: menu montado por App\Support\AdminMenu::for() — [grupo => [['label', 'icon', 'href' (null = em breve), 'active', 'count']]]
    member: App\Models\StaffMember da conta logada (rodapé com nome e cargo); opcional

    Menu lateral do painel da equipe (fundo escuro, detalhes dourados, item ativo em azul).

    <x-admin.sidebar :groups="$adminMenu" :member="$staffMember" />
--}}
<aside {{ $attributes->class('rt-admin-sidebar') }}>
    <a href="{{ route('admin.dashboard') }}" class="rt-admin-brand">
        <img src="/images/brand/icon.png" alt="" width="32" height="32" class="h-8 w-8">
        <span>
            <span class="rt-admin-brand-title block">Painel da Equipe</span>
            <span class="rt-admin-brand-sub block">{{ config('ot.name') }}</span>
        </span>
    </a>

    <nav aria-label="Painel da equipe" class="pb-3">
        @foreach ($groups as $group => $items)
            <p class="rt-admin-group">{{ $group }}</p>
            @foreach ($items as $item)
                @if ($item['href'] !== null)
                    <a href="{{ $item['href'] }}" class="rt-admin-link" @if ($item['active']) aria-current="page" @endif>
                        <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />{{ $item['label'] }}
                        @if ($item['count'] ?? null)<span class="rt-admin-count" aria-label="{{ $item['count'] }} aguardando">{{ $item['count'] > 99 ? '99+' : $item['count'] }}</span>@endif
                    </a>
                @else
                    <a class="rt-admin-link" aria-disabled="true">
                        <x-icon :name="$item['icon']" class="h-4 w-4 shrink-0" />{{ $item['label'] }}<span class="rt-admin-soon">Em breve</span>
                    </a>
                @endif
            @endforeach
        @endforeach
    </nav>

    @if ($member)
        <div class="rt-admin-sidebar-foot">
            <p class="font-semibold truncate">{{ $member->account?->name }}</p>
            <p class="text-gold">{{ $member->role->label() }} · Mundos: {{ $member->worldsLabel() }}</p>
        </div>
    @endif
</aside>
