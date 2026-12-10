@props(['options', 'result', 'ballot' => [], 'open' => false])
{{--
    Resultado de uma enquete de ranking (apuração por eliminação): a vencedora, a última rodada em barras e o resumo
    de cada rodada.

    Props:
    options: opções da enquete (PollOption)
    result: Poll::rankedResult() (rounds + winners)
    ballot: ids na ordem em que a conta logada votou (marca "seu voto" na 1ª escolha)
    open: enquete ainda aberta ("está na frente" em vez de "venceu")

    <x-poll.ranked :options="$poll->options" :result="$ranked" :ballot="$ballot" :open="$poll->isOpen()" />
--}}
@php
    $names = $options->pluck('text', 'id');
    $rounds = $result['rounds'];
    $last = end($rounds) ?: null;
    $winners = collect($result['winners'])->map(fn ($id) => $names[$id] ?? '?');
@endphp
<div {{ $attributes->class('space-y-3') }}>
    @if (! $last)
        <p class="text-xs text-muted">Ainda não há votos.</p>
    @else
        <x-alert :type="$winners->count() === 1 ? 'success' : 'info'">
            @if ($winners->count() === 1)
                <strong>{{ $winners->first() }}</strong>
                @if ($open)
                    está na frente{{ count($rounds) === 1 ? '' : ' depois de '.count($rounds).' rodadas' }}.
                @else
                    {{ count($rounds) === 1 ? 'venceu já na 1ª rodada' : 'venceu na '.count($rounds).'ª rodada' }}.
                @endif
            @else
                {{ $open ? 'Empatadas no momento:' : 'Empate entre' }} <strong>{{ $winners->join(', ', ' e ') }}</strong>.
            @endif
        </x-alert>

        <x-poll.results :options="$options->whereIn('id', array_keys($last['counts']))" :counts="$last['counts']" :total="$last['total']" :my-vote="$ballot[0] ?? null" />

        @if (count($rounds) > 1)
            <div>
                <p class="mb-1 text-[11px] font-semibold">Como foi a apuração</p>
                <ol class="space-y-1 text-[11px]">
                    @foreach ($rounds as $i => $round)
                        <li>
                            <span class="font-semibold">{{ $i + 1 }}ª rodada:</span>
                            <span class="text-muted">{{ collect($round['counts'])->sortDesc()->map(fn ($votes, $id) => ($names[$id] ?? '?').' '.$votes)->join(' · ') }}</span>
                            @if ($round['eliminated'])
                                — saiu {{ collect($round['eliminated'])->map(fn ($id) => $names[$id] ?? '?')->join(', ', ' e ') }}
                            @endif
                        </li>
                    @endforeach
                </ol>
                <p class="mt-1 text-[10px] text-muted">A cada rodada sai a opção menos votada, e quem a tinha em 1º passa a contar para a próxima opção da sua lista, até alguma passar de 50%.</p>
            </div>
        @endif
    @endif
</div>
