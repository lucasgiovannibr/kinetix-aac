@props(['poll', 'voted' => false])
{{--
    Chamada para a enquete em destaque (página inicial): título, quanto falta, votos, recompensa e o botão.

    Props:
    poll: Poll aberta e em destaque (scope featuredOpen), com voters_count
    voted: a conta logada já votou

    <x-poll.featured :poll="$featuredPoll" :voted="$featuredVoted" />
--}}
<x-panel title="Enquete em destaque" icon="vote" {{ $attributes }}>
    <div class="flex flex-wrap items-center gap-3">
        <div class="min-w-0 flex-1">
            <a href="{{ route('polls.show', $poll) }}" class="text-sm font-bold text-link">{{ $poll->title }}</a>
            <p class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-muted">
                <span>{{ $poll->timeLabel() }}</span>
                <span>• {{ number_format($poll->voters_count ?? $poll->voterCount(), 0, ',', '.') }} votos</span>
                @if ($poll->type !== 'single')<x-badge variant="info" soft>{{ $poll->typeLabel() }}</x-badge>@endif
                @if ($poll->rewardLabel())<x-badge variant="gold" soft icon="gift">{{ $poll->rewardLabel() }}</x-badge>@endif
            </p>
        </div>
        @if ($voted)
            <x-button variant="secondary" size="sm" :href="route('polls.show', $poll)" icon="check">Você já votou</x-button>
        @else
            <x-button variant="success" size="sm" :href="route('polls.show', $poll)" icon="vote">{{ $poll->type === 'quiz' ? 'Responder' : 'Votar' }}</x-button>
        @endif
    </div>
</x-panel>
