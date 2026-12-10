@props(['options', 'counts', 'myVote' => null])
{{--
    Barras com o resultado de uma enquete (votos e porcentagem por opção; a mais votada em negrito).

    Props:
    options: opções da enquete (PollOption, com id e text)
    counts: votos por opção [id da opção => total] (Poll::voteCounts())
    myVote: id da opção escolhida pela conta logada (marca "seu voto")

    <x-poll.results :options="$poll->options" :counts="$counts" :my-vote="$myVote" />
--}}
@php
    $total = (int) collect($counts)->sum();
    $max = collect($counts)->max() ?? 0;
@endphp
<div {{ $attributes->class('space-y-2') }}>
    @foreach ($options as $option)
        @php
            $votes = (int) ($counts[$option->id] ?? 0);
            $pct = $total ? round($votes / $total * 100, 1) : 0;
        @endphp
        <div>
            <div class="flex justify-between gap-2 text-xs">
                <span @class(['font-semibold' => $votes === $max && $max > 0])>{{ $option->text }}@if ($myVote === $option->id) <span class="text-[10px] text-success">(seu voto)</span>@endif</span>
                <span class="whitespace-nowrap text-muted">{{ $votes }} ({{ number_format($pct, 1, ',', '') }}%)</span>
            </div>
            <div class="mt-0.5 h-2.5 overflow-hidden rounded border border-line bg-surface">
                <span class="block h-full bg-secondary-light" style="width: {{ $pct }}%"></span>
            </div>
        </div>
    @endforeach
</div>
