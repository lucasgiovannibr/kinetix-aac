<div class="gw-card">
    <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-center">
        <a href="{{ route('guilds.show', $w->name1) }}" class="text-sm font-bold rt-link">{{ $w->name1 }}</a>
        <span class="text-[10px] font-bold uppercase text-[var(--color-danger)]">vs</span>
        <a href="{{ route('guilds.show', $w->name2) }}" class="text-sm font-bold rt-link">{{ $w->name2 }}</a>
    </div>
    <p class="mt-1 text-center text-[10px] text-[var(--text-muted)]">
        Começou em {{ $w->start->translatedFormat('d \d\e M. \d\e Y') }}
        @if ((int) $w->status === 1)
            @if ($w->end) · Termina em {{ $w->end->translatedFormat('d \d\e M. \d\e Y') }}@endif
        @elseif ($w->duration_days) · Duração: {{ $w->duration_days }} {{ $w->duration_days == 1 ? 'dia' : 'dias' }}
        @endif
    </p>
    @if ($w->frags_limit)<p class="text-center text-[10px]">{{ $w->frags_limit }} kills para vencer</p>@endif
    <p class="mt-1 text-center text-xs">{{ $w->name1 }}: <strong>{{ $w->kills1 }}</strong> kills — {{ $w->name2 }}: <strong>{{ $w->kills2 }}</strong> kills</p>
    @if ((int) $w->status === 4)
        <p class="mt-1 text-center text-xs">
            @if ($w->winner)
                A guilda <strong class="text-[var(--color-success)]">{{ $w->winner }}</strong> venceu!
                <span class="text-[10px] text-[var(--text-muted)]">({{ $w->byLimit ? 'atingiu o limite de kills' : 'fez mais kills quando o tempo acabou' }})</span>
            @else
                <strong>Empate.</strong>
            @endif
        </p>
    @endif
    <div class="mt-2 text-center"><x-button size="sm" :href="route('guild-wars.show', $w->id)">Detalhes</x-button></div>
</div>
