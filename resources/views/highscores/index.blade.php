@extends('layouts.app')

@section('title', 'Rankings')

@php
    use App\Support\Highscores;
    $page = fn ($p) => $players->url($p);
@endphp

@section('content')
    <x-panel title="Ranking" icon="trophy">
        <form method="GET" action="{{ route('highscores') }}" data-autosubmit data-loading-target="#hs-results">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="world" class="block text-xs text-muted mb-1">Mundo</label>
                    <x-select id="world" disabled title="O servidor tem um único mundo">
                        <option>All Worlds</option>
                    </x-select>
                </div>
                <div>
                    <label for="category" class="block text-xs text-muted mb-1">Categoria</label>
                    <x-select id="category" name="category">
                        @foreach (Highscores::CATEGORIES as $key => [$label])
                            <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <label for="vocation" class="block text-xs text-muted mb-1">Vocação</label>
                    <x-select id="vocation" name="vocation">
                        @foreach (Highscores::VOCATIONS as $key => [$label])
                            <option value="{{ $key }}" @selected($vocation === $key)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-line flex flex-wrap items-center gap-3">
                <span class="text-xs text-muted">Tipo de Mundo:</span>
                <div class="flex flex-wrap gap-4">
                    @foreach (Highscores::WORLD_TYPES as $key => [$label])
                        <x-checkbox name="type[]" :value="$key" :checked="in_array($key, $types, true)">{{ $label }}</x-checkbox>
                    @endforeach
                </div>
                <noscript><x-button size="sm">Filtrar</x-button></noscript>
            </div>

            <div class="flex items-center justify-between mt-3 pt-3 border-t border-line">
                <p class="text-[10px] text-muted">Total: <x-number :value="$players->total()" /> personagens</p>
                <p class="text-[10px] text-muted">Última atualização: <x-date :value="$updatedAt" format="d/m/Y, H:i:s" /></p>
            </div>
        </form>
    </x-panel>

    <div class="pb-body"><div class="pb-content" id="hs-results">
        @if ($players->isEmpty())
            <x-empty>Nenhum personagem encontrado com estes filtros.</x-empty>
        @else
            <x-table scroll class="min-w-max">
                    <thead>
                        <tr>
                            <th class="w-12">Posição</th>
                            <th>Nome</th>
                            <th>Vocação</th>
                            <th>Mundo</th>
                            <th class="text-right w-14">Nível</th>
                            <th class="text-right">{{ $valueTitle }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($players as $i => $p)
                            @php
                                $rank = $offset + $i + 1;
                            @endphp
                            <tr>
                                <td>
                                    <span @class([
                                        'font-bold text-medal-gold rank-gold' => $rank === 1,
                                        'font-bold text-medal-silver rank-silver' => $rank === 2,
                                        'font-bold text-medal-bronze rank-bronze' => $rank === 3,
                                        'text-muted' => $rank > 3,
                                    ])>{{ $rank }}.</span>
                                </td>
                                <td><x-character.link :name="$p->name" /></td>
                                <td class="text-muted">{{ $p->vocation }}</td>
                                <td class="text-muted">{{ $gameWorld->name }}</td>
                                <td class="text-right">{{ $p->level }}</td>
                                <td class="text-right font-semibold tabular-nums"><x-number :value="$p->value" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>

            <div class="py-3 flex flex-col items-center gap-2">
                <div class="text-[10px] text-muted">Mostrando <x-number :value="$players->firstItem()" />-<x-number :value="$players->lastItem()" /> de <x-number :value="$players->total()" /> characters</div>
                @if ($players->hasPages())
                    @php
                        $cur = $players->currentPage(); $last = $players->lastPage();
                        $from = max(1, min($cur - 2, $last - 4)); $to = min($last, $from + 4);
                    @endphp
                    @php
                        $links = [['chevrons-left', $cur > 1 ? 1 : null, 'Primeira Página'], ['chevron-left', $cur > 1 ? $cur - 1 : null, 'Página Anterior']];
                        foreach (range($from, $to) as $n) { $links[] = [null, $n === $cur ? null : $n, (string) $n, $n === $cur]; }
                        $links[] = ['chevron-right', $cur < $last ? $cur + 1 : null, 'Próxima Página'];
                        $links[] = ['chevrons-right', $cur < $last ? $last : null, 'Última Página'];
                    @endphp
                    <nav class="flex flex-wrap items-center justify-center gap-1" aria-label="Páginas">
                        @foreach ($links as $link)
                            @php
                                [$ico, $target, $label] = $link;
                                $active = $link[3] ?? false;
                            @endphp
                            <{{ $target ? 'a' : 'span' }} @if ($target) href="{{ $page($target) }}" @endif
                                @class(['hs-page', 'is-active' => $active, 'is-disabled' => ! $target && ! $active])
                                @if ($ico) title="{{ $label }}" @endif @if ($active) aria-current="page" @endif>
                                @if ($ico)
                                    <x-icon :name="$ico" class="w-3 h-3" />
                                @else
                                    {{ $label }}
                                @endif
                            </{{ $target ? 'a' : 'span' }}>
                        @endforeach
                    </nav>
                @endif
            </div>
        @endif
    </div></div>
@endsection
