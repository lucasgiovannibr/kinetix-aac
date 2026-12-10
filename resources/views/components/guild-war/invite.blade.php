@props(['war', 'opponent'])
{{--
    Props:
    war: convite de guerra (objeto de App\Support\GuildWars::list: frags_limit, duration_days, start, expires)
    opponent: nome da outra guilda

    Convite de guerra pendente (enviado ou recebido); os botões vêm no slot.

    <x-guild-war.invite :war="$w" :opponent="$w->name1">
        <x-button size="sm" variant="success">Aceitar</x-button>
    </x-guild-war.invite>
--}}
<div {{ $attributes->class('gw-card flex flex-wrap items-center justify-between gap-2') }}>
    <div class="min-w-0 text-[11px] text-muted">
        <p class="flex items-center gap-1.5 text-xs text-ink">
            <x-icon name="swords" class="w-4 h-4" />
            <a href="{{ route('guilds.show', $opponent) }}" class="font-bold rt-link">{{ $opponent }}</a>
        </p>
        <p>{{ $war->frags_limit }} kills para vencer · {{ $war->duration_days }} dias</p>
        <p>Enviado <x-date :value="$war->start" format="relative" /> · expira <x-date :value="$war->expires" format="relative" /></p>
    </div>
    @if ($slot->isNotEmpty())<div class="flex flex-wrap gap-1.5">{{ $slot }}</div>@endif
</div>
