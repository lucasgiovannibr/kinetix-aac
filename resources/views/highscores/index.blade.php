@extends('layouts.app')

@section('title', 'Rankings')

@php
    use App\Support\Highscores;
    $num = fn ($n) => number_format($n, 0, ',', '.');
    $page = fn ($p) => $players->url($p);
@endphp

@section('content')
    <x-panel title="Ranking" icon="trophy">
        <form method="GET" action="{{ route('highscores') }}" data-autosubmit>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <label for="world" class="block text-xs text-[var(--text-muted)] mb-1">Mundo</label>
                    <x-select id="world" disabled title="O servidor tem um único mundo">
                        <option>All Worlds</option>
                    </x-select>
                </div>
                <div>
                    <label for="category" class="block text-xs text-[var(--text-muted)] mb-1">Categoria</label>
                    <x-select id="category" name="category">
                        @foreach (Highscores::CATEGORIES as $key => [$label])
                            <option value="{{ $key }}" @selected($category === $key)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </div>
                <div>
                    <label for="vocation" class="block text-xs text-[var(--text-muted)] mb-1">Vocação</label>
                    <x-select id="vocation" name="vocation">
                        @foreach (Highscores::VOCATIONS as $key => [$label])
                            <option value="{{ $key }}" @selected($vocation === $key)>{{ $label }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div class="mt-3 pt-3 border-t border-[var(--box-inner-border)] flex flex-wrap items-center gap-3">
                <span class="text-xs text-[var(--text-muted)]">Tipo de Mundo:</span>
                <div class="flex flex-wrap gap-4">
                    @foreach (Highscores::WORLD_TYPES as $key => [$label])
                        <label class="flex items-center gap-1.5 cursor-pointer">
                            <input type="checkbox" name="type[]" value="{{ $key }}" class="w-3 h-3 accent-[var(--text-link)]" @checked(in_array($key, $types, true))>
                            <span class="text-xs">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                <noscript><x-button size="sm">Filtrar</x-button></noscript>
            </div>

            <div class="flex items-center justify-between mt-3 pt-3 border-t border-[var(--box-inner-border)]">
                <p class="text-[10px] text-[var(--text-muted)]">Total: {{ $num($players->total()) }} personagens</p>
                <p class="text-[10px] text-[var(--text-muted)]">Última atualização: {{ $updatedAt->format('d/m/Y, H:i:s') }}</p>
            </div>
        </form>
    </x-panel>

    <div class="pb-body"><div class="pb-content">
        @if ($players->isEmpty())
            <p class="py-6 text-center text-xs text-[var(--text-muted)]">Nenhum personagem encontrado com estes filtros.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-max text-xs">
                    <thead>
                        <tr class="bg-[var(--box-inner-bg)] border-b border-[var(--box-inner-border)]">
                            <th class="py-1.5 px-2 text-left w-12">Posição</th>
                            <th class="py-1.5 px-2 text-left">Nome</th>
                            <th class="py-1.5 px-2 text-left">Vocação</th>
                            <th class="py-1.5 px-2 text-left">Mundo</th>
                            <th class="py-1.5 px-2 text-right w-14">Nível</th>
                            <th class="py-1.5 px-2 text-right">{{ $valueTitle }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($players as $i => $p)
                            @php
                                $rank = $offset + $i + 1;
                            @endphp
                            <tr @class(['border-b border-[var(--box-inner-border)] hover:bg-[var(--hover-bg)]', 'bg-[var(--box-inner-bg)]/30' => $i % 2 === 0])>
                                <td class="py-1 px-2">
                                    <span @class([
                                        'font-bold text-[#ffd700] rank-gold' => $rank === 1,
                                        'font-bold text-[#c0c0c0] rank-silver' => $rank === 2,
                                        'font-bold text-[#cd7f32] rank-bronze' => $rank === 3,
                                        'text-[var(--text-muted)]' => $rank > 3,
                                    ])>{{ $rank }}.</span>
                                </td>
                                <td class="py-1 px-2"><a class="text-[var(--text-link)] hover:text-[var(--text-link-hover)] hover:underline" href="/characters?name={{ rawurlencode($p->name) }}">{{ $p->name }}</a></td>
                                <td class="py-1 px-2 text-[var(--text-muted)]">{{ $p->vocation }}</td>
                                <td class="py-1 px-2 text-[var(--text-muted)]">{{ config('ot.client.world_name') }}</td>
                                <td class="py-1 px-2 text-right">{{ $p->level }}</td>
                                <td class="py-1 px-2 text-right font-semibold tabular-nums">{{ $num($p->value) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="py-3 flex flex-col items-center gap-2">
                <div class="text-[10px] text-[var(--text-muted)]">Mostrando {{ $num($players->firstItem()) }}-{{ $num($players->lastItem()) }} de {{ $num($players->total()) }} characters</div>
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
