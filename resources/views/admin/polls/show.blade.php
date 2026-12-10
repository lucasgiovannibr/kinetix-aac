@extends('layouts.admin')

@section('title', 'Enquete')

@php
    $tz = config('app.timezone');
    $total = $voters;
@endphp

@section('header')
    <x-admin.page-header :title="$poll->title" :crumbs="['Conteúdo' => null, 'Enquetes' => route('admin.polls')]">
        <x-slot:badges><x-badge :variant="$poll->statusVariant()" soft>{{ $poll->statusLabel() }}</x-badge></x-slot:badges>
        <x-slot:actions>
            @if ($poll->status() !== 'scheduled')
                <x-button variant="secondary" size="sm" :href="route('polls.show', $poll)" icon="eye" target="_blank">Ver no site</x-button>
            @endif
            @if ($poll->status() === 'open')
                <form method="POST" action="{{ route('admin.polls.close', $poll) }}" data-confirm="Encerrar a enquete agora? Ninguém mais poderá votar e o resultado fica público.">
                    @csrf
                    <x-button variant="secondary" size="sm" icon="lock">Encerrar agora</x-button>
                </form>
            @endif
            <x-button variant="secondary" size="sm" :href="route('admin.polls.create', ['from' => $poll->id])" icon="copy">Duplicar</x-button>
            <x-button size="sm" :href="route('admin.polls.edit', $poll)" icon="pencil">Editar</x-button>
        </x-slot:actions>
        <x-slot:meta>
            <x-admin.meta icon="vote"><strong>{{ number_format($total, 0, ',', '.') }}</strong> votos</x-admin.meta>
            <x-admin.meta icon="list"><strong>{{ $poll->options->count() }}</strong> opções</x-admin.meta>
            <x-admin.meta icon="list-checks">{{ $poll->typeLabel() }}@if ($poll->type === 'multiple' && $poll->max_choices) (até {{ $poll->max_choices }})@endif</x-admin.meta>
            <x-admin.meta icon="shield">{{ $poll->rules() ? ucfirst(implode(', ', $poll->rules())) : 'Qualquer conta vota' }}</x-admin.meta>
            @if ($poll->featured)<x-admin.meta icon="star">Em destaque no site e no client</x-admin.meta>@endif
            @if ($poll->rewardLabel())<x-admin.meta icon="gift">{{ ucfirst($poll->rewardLabel()) }} · {{ number_format($rewardsPaid, 0, ',', '.') }} coins pagas até agora</x-admin.meta>@endif
            <x-admin.meta icon="eye">Resultado: {{ mb_strtolower($poll::RESULTS[$poll->results_visibility] ?? '') }}{{ $poll->allow_vote_change ? ' · pode trocar o voto' : '' }}</x-admin.meta>
            <x-admin.meta icon="calendar">{{ $poll->starts_at->setTimezone($tz)->format('d/m/Y H:i') }} até {{ $poll->ends_at->setTimezone($tz)->format('d/m/Y H:i') }}</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    @php
        $maxDay = max(1, collect($daily)->max('votes') ?? 0);
    @endphp
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <x-admin.card title="Resultado" icon="chart-bar">
            @if ($poll->description)<p class="mb-3 whitespace-pre-line text-xs">{{ $poll->description }}</p>@endif

            @if ($poll->options->isEmpty())
                <p class="text-xs text-muted">Esta enquete não tem opções.</p>
            @elseif ($total === 0)
                <x-admin.empty icon="vote">{{ $poll->status() === 'scheduled' ? 'A votação ainda não começou.' : 'Ninguém votou ainda.' }}</x-admin.empty>
                <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                    @foreach ($poll->options as $option)<li>{{ $option->text }}</li>@endforeach
                </ol>
            @elseif ($poll->type === 'ranked')
                <x-poll.ranked :options="$poll->options" :result="$ranked" :open="$poll->isOpen()" />
            @else
                <x-poll.results :options="$poll->options" :counts="$counts" :total="$voters" :correct="$poll->correctOption()?->id" />
                @if ($poll->type === 'quiz' && $poll->correctOption())
                    <p class="mt-2 text-[11px] text-muted"><strong class="text-success">{{ number_format($voters ? ($counts[$poll->correctOption()->id] ?? 0) / $voters * 100 : 0, 1, ',', '') }}%</strong> acertaram.</p>
                @endif
                @if ($poll->type === 'multiple')<p class="mt-2 text-[11px] text-muted">{{ number_format($counts->sum(), 0, ',', '.') }} escolhas de {{ number_format($voters, 0, ',', '.') }} contas; as porcentagens são sobre as contas.</p>@endif
            @endif
            @if ($poll->status() === 'open' && $poll->results_visibility !== 'always')
                <p class="mt-3 text-[11px] text-muted">No site, o resultado só aparece {{ $poll->results_visibility === 'after_close' ? 'quando a enquete terminar' : 'para quem já votou ou depois que a enquete terminar' }}.</p>
            @endif
        </x-admin.card>

        <x-admin.card title="Andamento" icon="activity">
            <div class="space-y-4">
                <div>
                    <div class="flex items-baseline justify-between gap-2 text-xs">
                        <span class="font-semibold">{{ $poll->timeLabel() }}</span>
                        <span class="text-muted">{{ $poll->progress() }}%</span>
                    </div>
                    <span class="rt-admin-progress mt-1"><span style="width: {{ $poll->progress() }}%"></span></span>
                    <p class="mt-1 flex justify-between text-[10px] text-muted">
                        <span>{{ $poll->starts_at->setTimezone($tz)->format('d/m H:i') }}</span>
                        <span>{{ $poll->ends_at->setTimezone($tz)->format('d/m H:i') }}</span>
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <x-stat label="Votos">{{ number_format($total, 0, ',', '.') }}</x-stat>
                    <x-stat label="Últimas 24 h">{{ number_format($lastDay, 0, ',', '.') }}</x-stat>
                </div>

                @if ($daily)
                    <div>
                        <p class="mb-1 text-[11px] font-semibold text-muted">Votos por dia</p>
                        <div class="rt-admin-daybars" role="img" aria-label="Votos por dia, de {{ $daily[0]['date']->format('d/m') }} a {{ end($daily)['date']->format('d/m') }}">
                            @foreach ($daily as $day)
                                <span title="{{ $day['date']->format('d/m') }}: {{ $day['votes'] }} {{ $day['votes'] === 1 ? 'voto' : 'votos' }}" style="height: {{ max(4, round($day['votes'] / $maxDay * 100)) }}%" @class(['is-empty' => $day['votes'] === 0])></span>
                            @endforeach
                        </div>
                        <p class="mt-1 flex justify-between text-[10px] text-muted">
                            <span>{{ $daily[0]['date']->format('d/m') }}</span>
                            <span>{{ end($daily)['date']->format('d/m') }}</span>
                        </p>
                    </div>
                @endif
            </div>
            <x-slot:footer>
                <form method="POST" action="{{ route('admin.polls.destroy', $poll) }}" data-confirm="Excluir a enquete &quot;{{ $poll->title }}&quot; e todos os {{ $total }} votos? Não dá para desfazer.">
                    @csrf
                    @method('DELETE')
                    <x-button variant="danger" size="sm" icon="trash-2">Excluir enquete</x-button>
                </form>
            </x-slot:footer>
        </x-admin.card>
    </div>

    @if ($segments)
        <x-admin.card title="Quem votou" icon="users" flush>
            <x-slot:actions>
                <div class="mr-auto flex flex-wrap gap-1.5">
                    <x-admin.chip :href="route('admin.polls.show', $poll)" :active="$segment === 'vocation'">Por vocação</x-admin.chip>
                    <x-admin.chip :href="route('admin.polls.show', [$poll, 'segment' => 'level'])" :active="$segment === 'level'">Por level</x-admin.chip>
                </div>
            </x-slot:actions>
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ $segment === 'level' ? 'Level' : 'Vocação' }}</th>
                        <th class="text-right">Contas</th>
                        @foreach ($poll->options as $option)<th class="text-right">{{ Str::limit($option->text, 24) }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($segments as $row)
                        @php($top = max($row['counts'] ?: [0]))
                        <tr>
                            <td class="font-semibold">{{ $row['label'] }}</td>
                            <td class="text-right">{{ number_format($row['voters'], 0, ',', '.') }}</td>
                            @foreach ($poll->options as $option)
                                @php($n = $row['counts'][$option->id] ?? 0)
                                <td @class(['text-right', 'font-semibold text-link' => $n > 0 && $n === $top])>
                                    {{ number_format($row['voters'] ? $n / $row['voters'] * 100 : 0, 0) }}%
                                    <span class="text-[10px] text-muted">({{ $n }})</span>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-slot:footer>
                <p class="text-[11px] text-muted">Cada conta entra pelo personagem de maior level que tem hoje.{{ $poll->type === 'ranked' ? ' No ranking, conta a 1ª escolha.' : '' }} A opção mais votada de cada linha fica destacada.</p>
            </x-slot:footer>
        </x-admin.card>
    @endif
@endsection
