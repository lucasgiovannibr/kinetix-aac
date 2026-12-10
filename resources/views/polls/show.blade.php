@extends('layouts.app')

@section('title', $poll->title)

@php
    $tz = config('app.timezone');
    $open = $poll->isOpen();
    $voted = $ballot !== [];
    $cards = $poll->hasImages();
    $correct = $poll->correctOption();
    $revealAnswer = $correct && ($voted || ! $open);
    $rankOrder = $poll->type === 'ranked' && $voted
        ? collect($ballot)->map(fn ($id) => $poll->options->firstWhere('id', $id))->filter()->merge($poll->options->whereNotIn('id', $ballot))
        : $poll->options;
@endphp

@section('content')
    <x-panel :title="$poll->title" icon="newspaper">
        <x-status />
        <x-back-link :href="route('polls')" class="mb-3">Voltar para Enquetes</x-back-link>

        <x-card class="mb-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="text-sm font-bold">{{ $poll->title }}</h3>
                <div class="flex flex-wrap gap-1">
                    @if ($poll->type !== 'single')<x-badge variant="info" soft>{{ $poll->typeLabel() }}</x-badge>@endif
                    @if ($poll->rewardLabel())<x-badge variant="gold" soft icon="gift">{{ $poll->rewardLabel() }}</x-badge>@endif
                    <x-badge :variant="$open ? 'success' : 'neutral'" class="uppercase">{{ $open ? 'Aberta' : 'Encerrada' }}</x-badge>
                </div>
            </div>
            <p class="mt-1 text-[10px] text-muted">
                {{ $poll->starts_at->setTimezone($tz)->locale('pt_BR')->translatedFormat('j M Y, H:i') }} - {{ $poll->ends_at->setTimezone($tz)->locale('pt_BR')->translatedFormat('j M Y, H:i') }}
                • {{ $voters }} {{ $voters === 1 ? 'voto' : 'votos' }}
                @if ($poll->rules()) • Para votar: {{ implode(', ', $poll->rules()) }}@endif
            </p>
            @if ($poll->description)<div class="mt-2 whitespace-pre-line text-xs">{{ $poll->description }}</div>@endif
        </x-card>

        @if ($canVote)
            <form method="POST" action="{{ route('polls.vote', $poll) }}" class="mb-4 space-y-2">
                @csrf
                <p class="text-xs font-semibold">{{ $poll->votingHint() }}</p>
                @if ($voted)<p class="text-[11px] text-muted">Você já votou. Pode mudar o voto até a enquete terminar.</p>@endif
                @if (! $voted && $poll->rewardLabel())<p class="text-[11px] text-muted">Recompensa: <x-coin :transferable="false" /> {{ $poll->rewardLabel() }}, creditada na hora na sua conta.</p>@endif

                @if ($poll->type === 'ranked')
                    <ol class="rt-option-list-items" data-rank-list>
                        @foreach ($rankOrder as $o)
                            <li class="rt-option-row" data-rank-row>
                                <span class="rt-option-row-number" data-rank-number>{{ $loop->iteration }}</span>
                                <input type="hidden" name="ranking[]" value="{{ $o->id }}">
                                <span class="tk-cat flex min-w-0 flex-1 items-center gap-2">
                                    @if ($o->imageUrl())<img src="{{ $o->imageUrl() }}" alt="{{ $o->text }}" class="h-10 w-10 shrink-0 rounded object-cover" loading="lazy">@endif
                                    <span class="min-w-0">
                                        <span class="block text-xs font-semibold">{{ $o->text }}</span>
                                        @if ($o->description)<span class="block text-[11px] text-muted">{{ $o->description }}</span>@endif
                                    </span>
                                </span>
                                <span class="rt-option-row-actions">
                                    <x-button type="button" variant="secondary" size="sm" icon="arrow-up" data-rank-up aria-label="Subir {{ $o->text }}" title="Subir" />
                                    <x-button type="button" variant="secondary" size="sm" icon="arrow-down" data-rank-down aria-label="Descer {{ $o->text }}" title="Descer" />
                                </span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div @class(['rt-poll-cards' => $cards, 'space-y-2' => ! $cards]) @if ($poll->type === 'multiple') data-max-checked="{{ $poll->max_choices ?? 0 }}" @endif>
                        @foreach ($poll->options as $o)
                            <x-poll.choice :option="$o" :input="$poll->type === 'multiple' ? 'checkbox' : 'radio'" :name="$poll->type === 'multiple' ? 'options[]' : 'option'"
                                :checked="in_array($o->id, $ballot, true)" :card="$cards" />
                        @endforeach
                    </div>
                @endif
                <x-form.error name="option" />
                <div class="flex justify-end"><x-button>{{ $voted ? 'Trocar voto' : 'Votar' }}</x-button></div>
            </form>
        @elseif ($open && ! $voted)
            <x-card as="p" class="mb-3 text-center text-xs">
                @guest <a href="{{ route('login') }}" class="rt-link font-semibold">Entre na sua conta</a> para votar.
                @else {{ $reason }}
                @endguest
            </x-card>
        @endif

        @if ($reward > 0)
            <x-alert type="success" class="mb-3">Você recebeu <x-coin :transferable="false" /> {{ number_format($reward, 0, ',', '.') }} coins por participar desta enquete.</x-alert>
        @endif

        @if ($revealAnswer)
            <x-alert :type="! $voted ? 'info' : (in_array($correct->id, $ballot, true) ? 'success' : 'warning')" class="mb-3">
                @if ($voted)
                    <strong>{{ in_array($correct->id, $ballot, true) ? 'Você acertou!' : 'Não foi dessa vez.' }}</strong>
                @endif
                A resposta certa é <strong>{{ $correct->text }}</strong>.
                @if ($poll->explanation)<span class="mt-1 block whitespace-pre-line">{{ $poll->explanation }}</span>@endif
            </x-alert>
        @endif

        @if ($showResults)
            <p class="mb-2 text-xs font-semibold">{{ $open ? 'Resultado parcial' : 'Resultado' }}</p>
            @if ($poll->type === 'ranked')
                <x-poll.ranked :options="$poll->options" :result="$ranked" :ballot="$ballot" :open="$poll->isOpen()" />
            @else
                <x-poll.results :options="$poll->options" :counts="$counts" :my-vote="$ballot" :total="$voters" :correct="$revealAnswer ? $correct->id : null" />
                @if ($poll->type === 'multiple')<p class="mt-2 text-[10px] text-muted">Cada conta pode escolher mais de uma opção, então as porcentagens somam mais de 100%.</p>@endif
            @endif
        @else
            <p class="text-[11px] text-muted">
                {{ $voted ? 'Seu voto foi registrado. ' : '' }}{{ $poll->results_visibility === 'after_close' ? 'O resultado aparece quando a enquete terminar.' : 'O resultado aparece depois que você votar ou quando a enquete terminar.' }}
            </p>
        @endif
    </x-panel>
@endsection
