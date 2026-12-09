@extends('layouts.app')

@section('title', $guild->name)

@section('content')
    <x-status />
    @error('guild')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror
    @if ($errors->member->any())<x-alert type="error" class="mb-3">{{ $errors->member->first() }}</x-alert>@endif

    <x-panel :title="$guild->name" icon="shield">
        <div class="mb-3 flex flex-wrap gap-2">
            <x-back-link :href="route('guilds')">Voltar para Guildas</x-back-link>
            <x-button variant="secondary" size="sm" icon="swords" :href="route('guilds.wars', $guild->name)">Guerras{{ $activeWars ? " ({$activeWars})" : '' }}</x-button>
            @auth<x-button variant="secondary" size="sm" icon="user-plus" :href="route('guilds.applications', $guild->name)">Candidaturas</x-button>@endauth
            @if ($canViewEvents)<x-button variant="secondary" size="sm" icon="scroll-text" :href="route('guilds.events', $guild->name)">Registro</x-button>@endif
            @if ($canManage)<x-button size="sm" icon="settings" :href="route('guilds.manage', $guild->name)">Gerenciar</x-button>@endif
        </div>

        <div class="flex flex-col sm:flex-row gap-4">
            <x-guild.logo :name="$guild->name" :src="$logo" size="gd-logo-lg" />
            <div class="min-w-0 flex-1">
                <h3 class="text-base font-bold">{{ $guild->name }}</h3>
                <p class="text-[11px] text-muted">Mundo: {{ config('ot.client.world_name') }} | Fundada em: {{ $founded }}</p>
                @if (trim($guild->motd) !== '')<p class="mt-2 text-xs italic">"{{ $guild->motd }}"</p>@endif
            </div>
        </div>

        <div class="mt-3 grid grid-cols-2 sm:grid-cols-3 gap-2">
            <x-stat label="Membros">{{ $members->count() }}</x-stat>
            <x-stat label="Guild Hall">{{ $hall ?? 'Nenhuma' }}</x-stat>
            <x-stat label="Líder">@if ($leader)<a href="{{ route('characters', ['name' => $leader->name]) }}" class="rt-link">{{ $leader->name }}</a>@else — @endif</x-stat>
        </div>

        @if ($description)
            <x-card class="mt-3">
                <p class="mb-1 text-[10px] text-muted">Descrição</p>
                <p class="whitespace-pre-line break-words text-xs">{{ $description }}</p>
            </x-card>
        @endif
    </x-panel>

    <x-panel :title="'Membros da Guilda ('.$members->count().')'" icon="users" class="gd-members">
        <div class="mb-2 flex justify-end">
            <x-checkbox name="hide_offline" class="gd-hide-offline">Ocultar offline</x-checkbox>
        </div>
        <x-table scroll class="min-w-max">
                <thead><tr><th>Rank</th><th>Nome e Título</th><th>Vocação</th><th class="text-center">Nível</th><th>Entrou em</th><th class="text-right">Status</th></tr></thead>
                <tbody>
                    @php
                        $lastRank = null;
                    @endphp
                    @foreach ($members as $m)
                        <tr @class(['gd-offline' => ! $m->online])>
                            <td class="font-semibold">{{ $m->rank !== $lastRank ? $m->rank : '' }}</td>
                            <td><a href="{{ route('characters', ['name' => $m->name]) }}" class="rt-link">{{ $m->name }}</a>@if ($m->nick)<span class="text-muted"> ({{ $m->nick }})</span>@endif</td>
                            <td>{{ $m->vocation_name }}</td>
                            <td class="text-center">{{ $m->level }}</td>
                            <td>{{ $m->joined_at?->setTimezone(config('app.timezone'))->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-right">{!! $m->online ? '<span class="font-semibold text-success">Online</span>' : '<span class="text-muted">Offline</span>' !!}</td>
                        </tr>
                        @php
                            $lastRank = $m->rank;
                        @endphp
                    @endforeach
                </tbody>
            </x-table>

        @if ($ownMembers->isNotEmpty())
            <div class="mt-3 space-y-2 border-t border-line pt-3">
                <p class="text-xs font-semibold">Seus personagens nesta guilda</p>
                @foreach ($ownMembers as $m)
                    <x-card compact class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <p class="text-xs sm:w-44"><strong>{{ $m->name }}</strong> <span class="text-muted">({{ $m->rank }})</span></p>
                        <form method="POST" action="{{ route('guilds.members.update', [$guild->name, $m->id]) }}" class="flex flex-1 flex-wrap items-center gap-2">
                            @csrf @method('PUT')
                            <div class="w-40"><x-field name="nick" :id="'own-nick-'.$m->id" :value="$m->nick" maxlength="{{ $nickMax }}" placeholder="Título" aria-label="Título de {{ $m->name }}" /></div>
                            <x-button variant="secondary" size="sm" icon="save">Salvar Título</x-button>
                        </form>
                        @if ($m->rank_level < 3)
                            <form method="POST" action="{{ route('guilds.leave', $guild->name) }}" data-confirm="Tirar {{ $m->name }} da guilda {{ $guild->name }}?">
                                @csrf
                                <input type="hidden" name="player" value="{{ $m->id }}">
                                <x-button variant="danger" size="sm" icon="log-out">Sair da Guilda</x-button>
                            </form>
                        @endif
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-panel>

    @if ($canInvite || $invites->isNotEmpty())
        <x-panel :title="'Convidados ('.$invites->count().')'" icon="mail">
            @if ($canInvite)
                <form method="POST" action="{{ route('guilds.invites.store', $guild->name) }}" class="mb-3 flex flex-col sm:flex-row sm:items-start gap-2">
                    @csrf
                    <div class="flex-1"><x-field name="character_name" placeholder="Nome do personagem" maxlength="30" required aria-label="Nome do personagem a convidar" /></div>
                    <x-button icon="user-plus">Convidar</x-button>
                </form>
            @endif

            @if ($invites->isEmpty())
                <p class="py-3 text-center text-xs text-muted">Nenhum convite pendente.</p>
            @else
                <x-table>
                    <thead><tr><th>Personagem</th><th>Convidado em</th><th class="text-right">Ações</th></tr></thead>
                    <tbody>
                        @foreach ($invites as $invite)
                            <tr>
                                <td><a href="{{ route('characters', ['name' => $invite->name]) }}" class="rt-link">{{ $invite->name }}</a> <span class="text-muted">· level {{ $invite->level }}</span></td>
                                <td>{{ $invite->invited_at->format('d/m/Y') }}</td>
                                <td class="text-right">
                                    <div class="flex justify-end gap-1.5">
                                        @if ($accountId && (int) $invite->account_id === (int) $accountId)
                                            <form method="POST" action="{{ route('guilds.invites.accept', [$guild->name, $invite->id]) }}">@csrf<x-button variant="success" size="sm">Aceitar</x-button></form>
                                            <form method="POST" action="{{ route('guilds.invites.decline', [$guild->name, $invite->id]) }}">@csrf<x-button variant="secondary" size="sm">Recusar</x-button></form>
                                        @elseif ($canInvite)
                                            <form method="POST" action="{{ route('guilds.invites.destroy', [$guild->name, $invite->id]) }}" data-confirm="Cancelar o convite de {{ $invite->name }}?">@csrf @method('DELETE')<x-button variant="danger" size="sm">Cancelar</x-button></form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                @if ($invites->contains(fn ($i) => (int) $i->account_id === (int) $accountId))
                    <p class="mt-2 text-[10px] text-muted">Para aceitar, o personagem precisa estar fora do jogo.</p>
                @endif
            @endif
        </x-panel>
    @endif
@endsection
