@props(['history', 'accountId'])
{{--
    Aba Histórico da ficha da conta: linha do tempo com tudo o que aconteceu, filtro por assunto e por data.

    Props:
    history: ['items' => paginador de App\Support\AccountTimeline, 'kind', 'from', 'to', 'chips', 'retentionDays']
    account-id: número da conta (para os links dos filtros)

    <x-admin.account-timeline :history="$history" :account-id="$account['id']" />
--}}
<x-admin.card title="Histórico da conta" icon="history" {{ $attributes }}>
    <x-slot:toolbar>
        <div class="flex flex-wrap items-center gap-1.5">
            @foreach ($history['chips'] as $chip)
                <x-admin.chip :href="$chip['href']" :active="$history['kind'] === $chip['key']" :count="$chip['count']">{{ $chip['label'] }}</x-admin.chip>
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.players.show', $accountId) }}" class="flex flex-wrap items-center gap-1.5">
            <input type="hidden" name="tab" value="history">
            @if ($history['kind'] !== '')<input type="hidden" name="kind" value="{{ $history['kind'] }}">@endif
            <x-input type="date" name="from" :value="$history['from']" aria-label="De" data-tooltip="De" class="w-36" />
            <x-input type="date" name="to" :value="$history['to']" aria-label="Até" data-tooltip="Até" class="w-36" />
            <x-button size="sm" icon="search" class="h-[30px]">Filtrar</x-button>
            @if ($history['from'] || $history['to'])
                <x-button variant="secondary" size="sm" icon="x" class="h-[30px]" :href="route('admin.players.show', array_filter(['account' => $accountId, 'tab' => 'history', 'kind' => $history['kind']]))">Limpar</x-button>
            @endif
        </form>
    </x-slot:toolbar>

    @if ($history['items']->isEmpty())
        <x-admin.empty icon="history">Nada registrado com estes filtros.</x-admin.empty>
    @else
        <x-timeline label="Histórico da conta">
            @foreach ($history['items'] as $item)
                <x-timeline.item :title="$item->title" :icon="$item->icon" :variant="$item->variant" :date="$item->date" :by="$item->by"><div class="whitespace-normal">
                    @if ($item->detail)<p class="whitespace-pre-line break-words">{{ str($item->detail)->limit(500) }}</p>@endif
                    @if ($item->ip || $item->agent)
                        <p>
                            @if ($item->ip)IP <a href="{{ route('admin.players', ['q' => $item->ip]) }}" class="rt-link" data-tooltip="Ver contas com este IP">{{ $item->ip }}</a>@endif
                            {{ $item->ip && $item->agent ? '·' : '' }} {{ $item->agent }}
                        </p>
                    @endif
                    @if ($item->url)<p><a href="{{ $item->url }}" class="rt-link">{{ $item->link }}</a></p>@endif
                </div></x-timeline.item>
            @endforeach
        </x-timeline>
    @endif

    <x-slot:footer>
        <x-pagination :paginator="$history['items']" label="registros" />
        <p class="text-[11px] text-muted">
            Acessos e mudanças feitas pelo jogador (senha, e-mail, 2FA) só aparecem a partir do dia em que este registro foi ligado.
            @if ($history['retentionDays'] > 0)Acessos e IPs são apagados depois de {{ $history['retentionDays'] }} dias.@endif
        </p>
    </x-slot:footer>
</x-admin.card>
