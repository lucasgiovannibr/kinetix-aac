@extends('layouts.app')

@section('title', 'Candidaturas — '.$guild->name)

@php
    $statusLabel = ['pending' => 'Pendente', 'accepted' => 'Aceita', 'rejected' => 'Recusada', 'withdrawn' => 'Cancelada'];
@endphp

@section('content')
    <x-status />
    @error('application')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror

    <x-panel :title="'Candidaturas — '.$guild->name" icon="user-plus">
        <x-back-link :href="route('guilds.show', $guild->name)" class="mb-3">Voltar para a Guilda</x-back-link>

        @if ($canManage)
            <p class="mb-2 text-xs font-semibold">Candidaturas pendentes</p>
            @forelse ($pending as $app)
                @php
                    $p = $players[$app->player_id] ?? null;
                @endphp
                <div class="mng-row mb-2">
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold">@if ($p)<a href="{{ route('characters', ['name' => $p->name]) }}" class="rt-link">{{ $p->name }}</a> <span class="font-normal text-[var(--text-muted)]">· {{ config('ot.vocations')[$p->vocation] ?? '' }} · level {{ $p->level }}</span>@else Personagem removido @endif</p>
                        @if ($app->message)<p class="mt-0.5 text-[11px] break-words">"{{ $app->message }}"</p>@endif
                        <p class="text-[10px] text-[var(--text-muted)]">{{ $app->created_at->locale('pt_BR')->diffForHumans() }}</p>
                    </div>
                    <form method="POST" action="{{ route('guilds.applications.decide', [$guild->name, $app->id]) }}" class="flex gap-1.5">
                        @csrf
                        <x-button variant="success" size="sm" name="decision" value="accept">Aceitar</x-button>
                        <x-button variant="danger" size="sm" name="decision" value="reject">Recusar</x-button>
                    </form>
                </div>
            @empty
                <p class="py-3 text-center text-xs text-[var(--text-muted)]">Nenhuma candidatura pendente.</p>
            @endforelse
            <p class="mt-2 text-[10px] text-[var(--text-muted)]">Só dá para aceitar personagens que estão fora do jogo.</p>
        @else
            <p class="mb-2 text-xs font-semibold">Candidatar-se a {{ $guild->name }}</p>
            @if ($characters->isEmpty())
                <p class="text-xs text-[var(--text-muted)]">Você não tem personagens sem guilda para se candidatar.</p>
            @else
                <form method="POST" action="{{ route('guilds.apply', $guild->name) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="player" class="rt-label">Personagem</label>
                        <select id="player" name="player" class="rt-input">@foreach ($characters as $c)<option value="{{ $c->id }}">{{ $c->name }} (level {{ $c->level }})</option>@endforeach</select>
                        @error('player')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="message" class="rt-label">Mensagem <span class="font-normal text-[var(--text-muted)]">(opcional)</span></label>
                        <textarea id="message" name="message" rows="3" maxlength="255" class="rt-input resize-y" placeholder="Conte um pouco sobre você para a liderança.">{{ old('message') }}</textarea>
                    </div>
                    <div class="flex justify-end"><x-button>Enviar Candidatura</x-button></div>
                </form>
            @endif
        @endif
    </x-panel>

    @if ($mine->isNotEmpty())
        <x-panel title="Minhas Candidaturas" icon="ticket">
            <table class="chr-list">
                <thead><tr><th>Personagem</th><th>Enviada</th><th>Situação</th><th></th></tr></thead>
                <tbody>
                    @foreach ($mine as $app)
                        <tr>
                            <td>{{ \App\Support\Guilds::db()->table('players')->where('id', $app->player_id)->value('name') ?? '—' }}</td>
                            <td>{{ $app->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $statusLabel[$app->status] ?? $app->status }}@if ($app->decided_by) <span class="text-[var(--text-muted)]">por {{ $app->decided_by }}</span>@endif</td>
                            <td class="text-right">
                                @if ($app->status === 'pending')
                                    <form method="POST" action="{{ route('guilds.applications.withdraw', [$guild->name, $app->id]) }}">@csrf<button class="rt-link text-[10px]">Cancelar</button></form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    @endif
@endsection
