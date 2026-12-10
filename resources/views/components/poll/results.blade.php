@props(['options', 'counts', 'myVote' => null, 'total' => null, 'correct' => null])
{{--
    Barras com o resultado de uma enquete (votos e porcentagem por opção; a mais votada em negrito; miniatura se a opção tiver imagem).

    Props:
    options: opções da enquete (PollOption, com id e text)
    counts: votos por opção [id da opção => total] (Poll::voteCounts())
    myVote: id (ou lista de ids) das opções escolhidas pela conta logada (marca "seu voto")
    correct: id da opção certa (quiz), marcada com "resposta certa"
    total: base da porcentagem; padrão = soma dos votos. Na múltipla escolha, passe o número de contas que votaram.

    <x-poll.results :options="$poll->options" :counts="$counts" :my-vote="$ballot" :total="$voters" />
--}}
@php
    $total = (int) ($total ?? collect($counts)->sum());
    $mine = array_map('intval', (array) $myVote);
    $max = collect($counts)->max() ?? 0;
@endphp
<div {{ $attributes->class('space-y-2') }}>
    @foreach ($options as $option)
        @php
            $votes = (int) ($counts[$option->id] ?? 0);
            $pct = $total ? round($votes / $total * 100, 1) : 0;
        @endphp
        <div>
            <div class="flex items-end justify-between gap-2 text-xs">
                <span @class(['flex items-center gap-2', 'font-semibold' => $votes === $max && $max > 0])>
                    @if ($option->image_path)<img src="{{ $option->imageUrl() }}" alt="" class="h-7 w-7 shrink-0 rounded object-cover" loading="lazy">@endif
                    <span>{{ $option->text }}@if (in_array($option->id, $mine, true)) <span class="text-[10px] text-success">(seu voto)</span>@endif @if ($correct !== null && (int) $correct === $option->id) <x-badge variant="success" soft icon="check">resposta certa</x-badge>@endif</span>
                </span>
                <span class="whitespace-nowrap text-muted">{{ $votes }} ({{ number_format($pct, 1, ',', '') }}%)</span>
            </div>
            <div class="mt-0.5 h-2.5 overflow-hidden rounded border border-line bg-surface">
                <span class="block h-full bg-secondary-light" style="width: {{ $pct }}%"></span>
            </div>
        </div>
    @endforeach
</div>
