@props(['war', 'details' => true])
{{--
    Props:
    war: guerra (objeto montado pelo GuildWarController: name1, name2, kills1, kills2, status, start, end...)
    details: mostra o link "Detalhes" (desligue na própria página da guerra)

    Cartão de uma guerra de guildas (placar, datas e vencedor).

    <x-guild-war.card :war="$war" />
    <x-guild-war.card :war="$war" :details="false" />
--}}
@php
    $w = $war;
@endphp
<div {{ $attributes->class('gw-card space-y-0.5 text-center text-[11px] text-muted') }}>
    <p class="mb-1 flex flex-wrap items-center justify-center gap-x-2 gap-y-1">
        <x-icon name="shield" class="w-4 h-4 text-ink" />
        <a href="{{ route('guilds.show', $w->name1) }}" class="text-sm font-bold rt-link">{{ $w->name1 }}</a>
        <span class="text-xs">vs</span>
        <a href="{{ route('guilds.show', $w->name2) }}" class="text-sm font-bold rt-link">{{ $w->name2 }}</a>
    </p>
    <p>Mundo: {{ config('ot.client.world_name') ?: '—' }}</p>
    <p>
        Começou em {{ $w->start->translatedFormat('d \d\e M. \d\e Y') }}
        @if ($w->end) · {{ (int) $w->status === 4 ? 'Terminou' : 'Termina' }} em {{ $w->end->translatedFormat('d \d\e M. \d\e Y') }}
        @elseif ($w->duration_days) · Duração: {{ $w->duration_days }} {{ $w->duration_days == 1 ? 'dia' : 'dias' }}
        @endif
    </p>
    @if ($w->frags_limit)<p>{{ $w->frags_limit }} kills para vencer</p>@endif
    <p class="text-xs text-ink"><strong>{{ $w->name1 }}</strong>: {{ $w->kills1 }} kills — <strong>{{ $w->name2 }}</strong>: {{ $w->kills2 }} kills</p>
    @if ((int) $w->status === 4)
        <p class="inline-flex items-center gap-1 text-xs text-ink">
            @if ($w->winner)
                <x-icon name="trophy" class="w-3.5 h-3.5 text-coin" />A guilda <strong>{{ $w->winner }}</strong> venceu{{ $w->surrendered ? ' por rendição de '.$w->surrendered : '' }}!
            @else
                <strong>Empate.</strong>
            @endif
        </p>
    @endif
    @if ($details)
        <p class="pt-1"><a href="{{ route('guild-wars.show', $w->id) }}" class="rt-link inline-flex items-center gap-0.5">Detalhes<x-icon name="chevron-right" class="w-3 h-3" /></a></p>
    @endif
</div>
