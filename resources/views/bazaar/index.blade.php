@extends('layouts.app')

@section('title', $title)

@php
    $tabs = ['current' => ['Leilões Atuais', 'bazaar'], 'history' => ['Histórico', 'bazaar.history']];
    if (auth()->check()) {
        $tabs += ['mine' => ['Meus Leilões', 'bazaar.mine'], 'bids' => ['Meus Lances', 'bazaar.bids'], 'watched' => ['Leilões Favoritos', 'bazaar.watched']];
    }
    $n = fn ($v) => number_format((int) $v, 0, ',', '.');
    $routeName = $tabs[$tab][1];
    $isHistory = $tab === 'history';
@endphp

@section('content')
    <x-status />

    <x-panel :title="$title" icon="coins">
        <p class="mb-3 text-xs">{{ $intro }}</p>

        <nav class="mb-3 flex flex-wrap gap-1.5 text-[11px]">
            @foreach ($tabs as $key => [$label, $route])
                <a href="{{ route($route) }}" class="tk-filter {{ $tab === $key ? 'is-active' : '' }}">{{ $label }}</a>
            @endforeach
        </nav>

        <x-card as="form" method="GET" action="{{ route($routeName) }}" class="grid grid-cols-1 xl:grid-cols-2 gap-x-4 gap-y-2 text-xs">
            <div class="flex items-center gap-2">
                <label for="bz-voc" class="w-24 shrink-0">Vocações:</label>
                <x-select id="bz-voc" name="vocation">
                    <option value="">Todas as Vocações</option>
                    @foreach (\App\Support\Bazaar::VOCATIONS as $id => [$label])<option value="{{ $id }}" @selected($f['vocation'] === $id)>{{ $label }}</option>@endforeach
                </x-select>
            </div>
            <div class="flex items-center gap-2">
                <label for="bz-search" class="w-24 shrink-0">Buscar:</label>
                <x-input id="bz-search" name="search" :value="$f['search']" maxlength="30" placeholder="Nome do Personagem" />
            </div>
            <div class="flex items-center gap-2">
                <span class="w-24 shrink-0">Nível:</span>
                <x-input name="level_min" type="number" min="0" :value="$f['level_min']" placeholder="Mín" aria-label="Nível mínimo" />
                <span>-</span>
                <x-input name="level_max" type="number" min="0" :value="$f['level_max']" placeholder="Máx" aria-label="Nível máximo" />
            </div>
            <div class="flex items-center gap-2">
                <span class="w-24 shrink-0">Lance atual:</span>
                <x-input name="bid_min" type="number" min="0" :value="$f['bid_min']" placeholder="Mín" aria-label="Lance mínimo" />
                <span>-</span>
                <x-input name="bid_max" type="number" min="0" :value="$f['bid_max']" placeholder="Máx" aria-label="Lance máximo" />
            </div>
            <div class="flex items-center gap-2">
                <label for="bz-sort" class="w-24 shrink-0">Ordenar por:</label>
                <x-select id="bz-sort" name="sort">@foreach (\App\Support\Bazaar::SORTS as $k => $l)<option value="{{ $k }}" @selected($f['sort'] === $k)>{{ $l }}</option>@endforeach</x-select>
                <x-select name="dir" aria-label="Direção">
                    <option value="asc" @selected($f['dir'] === 'asc')>menor / mais antigo</option>
                    <option value="desc" @selected($f['dir'] === 'desc')>maior / mais recente</option>
                </x-select>
            </div>
            @if ($isHistory)
                <div class="flex items-center gap-2">
                    <label for="bz-status" class="w-24 shrink-0">Status:</label>
                    <x-select id="bz-status" name="status">
                        <option value="">Todos</option>
                        @foreach (\App\Support\Bazaar::HISTORY_FILTERS as $k => [$l])<option value="{{ $k }}" @selected($f['status'] === $k)>{{ $l }}</option>@endforeach
                    </x-select>
                </div>
            @endif
            <div class="xl:col-span-2 flex justify-end gap-2">
                <x-button variant="secondary" size="sm" :href="route($routeName)">Limpar filtros</x-button>
                <x-button size="sm">Aplicar</x-button>
            </div>
        </x-card>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        <p class="px-1 pt-1 text-right text-[11px] text-muted">Resultados: {{ $n($auctions->total()) }}</p>
        @forelse ($auctions as $a)
            <article class="bz-card">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <a href="{{ route('bazaar.show', $a->id) }}" class="text-sm font-bold rt-link">{{ $a->name }}</a>
                        <p class="text-[10px] text-muted">Nível: {{ $a->level }} | Vocação: {{ $a->vocation_name }} | {{ $a->sex_name }} | Mundo: {{ config('ot.client.world_name') }}</p>
                    </div>
                    @auth
                        <form method="POST" action="{{ route('bazaar.watch', $a->id) }}">
                            @csrf
                            <button class="bz-star {{ $a->watched ? 'is-on' : '' }}" title="{{ $a->watched ? 'Remover dos favoritos' : 'Adicionar aos favoritos' }}" aria-label="{{ $a->watched ? 'Remover dos favoritos' : 'Adicionar aos favoritos' }}">★</button>
                        </form>
                    @endauth
                </div>

                <div class="mt-2 grid grid-cols-1 sm:grid-cols-[1fr_auto_auto] gap-3">
                    <div class="text-[11px]">
                        @forelse ($a->highlights as $h)
                            <p class="truncate">{{ $h }}</p>
                        @empty
                            <p class="text-muted">Sem destaques informados.</p>
                        @endforelse
                    </div>
                    <dl class="bz-summary">
                        <dt>Início do Leilão:</dt><dd>{{ $a->start->translatedFormat('d \d\e M. \d\e Y, H:i') }}</dd>
                        @if ($a->open || (int) $a->status === 0)
                            <dt>Tempo Restante:</dt><dd><strong>{{ \App\Support\Bazaar::remaining($a->end) }}</strong><span class="block text-[10px] text-muted">{{ $a->end->translatedFormat('d \d\e M. \d\e Y, H:i') }}</span></dd>
                            <dt>{{ $a->current_bid > 0 ? 'Lance Atual:' : 'Lance Mínimo:' }}</dt><dd class="bz-coins"><x-coin class="mr-1" />{{ $n($a->bid_value) }}</dd>
                        @else
                            <dt>Fim do Leilão:</dt><dd>{{ $a->end->translatedFormat('d \d\e M. \d\e Y, H:i') }}</dd>
                            <dt>{{ $a->current_bid > 0 ? 'Lance Vencedor:' : 'Lance Mínimo:' }}</dt><dd class="bz-coins"><x-coin class="mr-1" />{{ $n($a->bid_value) }}</dd>
                            <dt>Status:</dt><dd>{{ $a->status_label }}</dd>
                        @endif
                        @if ($tab === 'bids')
                            <dt>Meu Limite de Lance:</dt><dd>{{ $n($a->my_limit) }} @if ((int) $a->bidder_account_id === auth()->id())<span class="text-[10px] font-semibold text-success">({{ $a->open ? 'vencendo' : 'vencedor' }})</span>@else<span class="text-[10px] text-danger">(superado)</span>@endif</dd>
                        @endif
                    </dl>
                    @if ($a->open && (int) $a->seller_account_id !== auth()->id())
                        <form method="GET" action="{{ route('bazaar.bid', $a->id) }}" class="bz-bid">
                            <x-input name="amount" type="number" min="{{ $a->min_bid }}" placeholder="{{ $n($a->min_bid) }}" aria-label="Dar Lance: {{ $a->name }}" />
                            <x-button size="sm" block>Dar Lance</x-button>
                        </form>
                    @endif
                </div>
            </article>
        @empty
            <p class="py-6 text-center text-xs text-muted">Nenhum leilão encontrado.</p>
        @endforelse
        <x-pagination :paginator="$auctions" label="leilões" />
    </div></div>
@endsection
