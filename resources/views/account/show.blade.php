@extends('layouts.app')

@section('title', 'Minha Conta')

@php
    $world = $gameWorld->name;
    $mainId = $options->firstWhere('main', true)?->player_id;
    $dateFmt = fn ($d) => $d->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i:s');
@endphp

@section('content')
    {{-- Twitch --}}
    <x-panel title="Twitch" icon="twitch">
        <x-status />
        <x-account.freeze-notice :freeze="$accountFreeze" />
        <x-account.requirements-notice :requirements="$pendingRequirements" />
        <x-card class="flex flex-col sm:flex-row sm:items-center gap-3">
            <p class="flex-1 text-xs text-muted leading-relaxed">Vincule sua conta da Twitch e, se você faz lives, inscreva seu canal no programa de parceiros.</p>
            <x-button size="sm" icon="twitch" :href="route('account.twitch')" class="shrink-0">Twitch</x-button>
        </x-card>
    </x-panel>

    {{-- Minhas Denúncias --}}
    <x-panel title="Minhas Denúncias" icon="file-warning">
        @if ($reports->isEmpty())
            <div class="py-4 text-center text-xs text-muted">
                <x-icon name="file-warning" class="w-7 h-7 mx-auto mb-2 opacity-60" />
                Você ainda não fez nenhuma denúncia.
            </div>
        @else
            <div class="space-y-1.5">
                @foreach ($reports as $ticket)
                    <x-card as="a" compact href="{{ route('account.tickets.show', $ticket) }}" class="flex items-center justify-between gap-3">
                        <span class="min-w-0">
                            <span class="block truncate text-xs font-semibold text-link">#{{ $ticket->id }} — {{ $ticket->subject }}</span>
                            <span class="text-[10px] text-muted">{{ $ticket->reported_name ? 'Denunciado: '.$ticket->reported_name.' · ' : '' }}{{ $ticket->created_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y') }}</span>
                        </span>
                        <x-ticket.status :ticket="$ticket" />
                    </x-card>
                @endforeach
            </div>
        @endif
        <p class="mt-3 text-center"><a href="{{ route('account.tickets.create', ['category' => 'report']) }}" class="rt-link inline-flex items-center gap-1 text-[10px]">Fazer uma denúncia <x-icon name="arrow-right" class="w-3 h-3" /></a></p>
    </x-panel>

    {{-- Suporte --}}
    <x-panel title="Suporte" icon="headphones">
        <x-card class="flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="flex-1">
                <p class="flex items-center gap-1 text-xs font-semibold"><x-icon name="ticket" class="w-3 h-3" />Meus Tickets</p>
                <p class="text-[10px] text-muted">Visualize seus tickets de suporte ou crie um novo.@if ($openTickets) <strong>{{ $openTickets }} em andamento.</strong>@endif</p>
            </div>
            <div class="flex gap-2 shrink-0">
                <x-button variant="success" size="sm" :href="route('account.tickets.create')" class="w-[120px]">Abrir Ticket</x-button>
                <x-button variant="secondary" size="sm" :href="route('support')" class="w-[120px]">Ver Tickets</x-button>
            </div>
        </x-card>
    </x-panel>

    {{-- Status da Conta --}}
    <x-panel title="Status da Conta" icon="crown">
        <div class="flex flex-col md:flex-row gap-4">
            <div class="flex flex-1 items-start gap-3">
                <div class="acc-badge {{ $vip['active'] ? 'acc-badge-vip' : 'acc-badge-free' }}"><x-icon name="crown" class="w-6 h-6" /></div>
                <div class="min-w-0">
                    @if ($vip['active'])
                        <p class="text-sm font-semibold text-success">Conta VIP</p>
                        <p class="text-xs">
                            @if ($vip['ends_at']?->isFuture())
                                Seu Tempo VIP termina em {{ $dateFmt($vip['ends_at']) }}
                            @else
                                Você tem {{ $vip['days'] }} {{ $vip['days'] === 1 ? 'dia' : 'dias' }} de VIP.
                            @endif
                        </p>
                    @else
                        <p class="text-sm font-semibold text-danger">Conta Gratuita</p>
                        <p class="text-xs">
                            @if ($vip['ends_at'])
                                Seu Tempo VIP expirou em {{ $dateFmt($vip['ends_at']) }}
                            @else
                                Você ainda não tem Tempo VIP.
                            @endif
                        </p>
                        <p class="mt-1 text-xs">Sem tempo VIP ativo. Assine para ganhar os benefícios abaixo, ou resgate um game code se tiver um.</p>
                    @endif
                    <p class="mt-1 flex items-center gap-1 text-[11px] text-muted"><x-coin />Coins: <strong>{{ number_format($account->totalCoins(), 0, ',', '.') }}</strong></p>
                </div>
            </div>
            <div class="flex flex-col gap-1.5 md:w-[158px] shrink-0">
                <x-button size="sm" icon="settings" :href="route('account.manage')">Gerenciar Conta</x-button>
                <x-button size="sm" icon="crown" href="{{ route('vip') }}">Comprar Tempo VIP</x-button>
                <x-button size="sm" icon="coins" href="{{ route('shop') }}">Comprar Coins</x-button>
                <x-button size="sm" variant="success" icon="gift" :href="route('account.game-code')">Usar Game Code</x-button>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3 border-t border-line pt-4">
            @foreach ([
                ['zap', 'from-orange-400 to-orange-600', 'Cada monstro derrotado concede 10% de bônus de experiência'],
                ['hourglass', 'from-blue-500 to-blue-700', 'Armas de exercício iniciam automaticamente após a anterior terminar'],
                ['sparkles', 'from-fuchsia-500 to-purple-700', 'Receba todas as 7 bênçãos ao comprar do NPC da Inquisição'],
            ] as [$ico, $grad, $text])
                <x-card class="flex items-center gap-2 p-2">
                    <span class="grid size-8 shrink-0 place-items-center rounded bg-gradient-to-b {{ $grad }} text-white shadow"><x-icon :name="$ico" class="w-4 h-4" /></span>
                    <span class="text-[10px] leading-tight text-muted">{{ $text }}</span>
                </x-card>
            @endforeach
        </div>
        <p class="mt-3 text-center"><a href="{{ route('vip') }}" class="rt-link inline-flex items-center gap-1 text-[10px]">Ver todos os benefícios VIP <x-icon name="arrow-right" class="w-3 h-3" /></a></p>
    </x-panel>

    {{-- Meus Personagens --}}
    @if ($guildInvites->isNotEmpty())
        <x-panel title="Convites de Guilda" icon="mail">
            @error('guild')<x-alert type="error" class="mb-3">{{ $message }}</x-alert>@enderror
            <div class="space-y-2">
                @foreach ($guildInvites as $invite)
                    <x-card compact class="flex flex-wrap items-center gap-2">
                        <p class="min-w-0 flex-1 text-xs"><strong>{{ $invite->player_name }}</strong> foi convidado para <a href="{{ route('guilds.show', $invite->guild_name) }}" class="rt-link font-semibold">{{ $invite->guild_name }}</a> <span class="text-[10px] text-muted">em {{ $invite->invited_at->format('d/m/Y') }}</span></p>
                        <div class="flex gap-1.5">
                            <form method="POST" action="{{ route('guilds.invites.accept', [$invite->guild_name, $invite->player_id]) }}">@csrf<x-button variant="success" size="sm">Aceitar</x-button></form>
                            <form method="POST" action="{{ route('guilds.invites.decline', [$invite->guild_name, $invite->player_id]) }}">@csrf<x-button variant="secondary" size="sm">Recusar</x-button></form>
                        </div>
                    </x-card>
                @endforeach
            </div>
            <p class="mt-2 text-[10px] text-muted">Para aceitar, o personagem precisa estar fora do jogo.</p>
        </x-panel>
    @endif

    <x-panel title="Meus Personagens" icon="users">
        @if ($players->isEmpty())
            <x-card class="text-xs">Você ainda não tem personagens. Use o botão "Criar Personagem" abaixo.</x-card>
        @else
            {{-- Personagem que representa a conta no ranking de loyalty (o principal, que aparece primeiro no client) --}}
            @php($mainPlayer = $players->firstWhere('id', $mainId))
            <x-card class="mb-3">
                <div class="mb-2 flex items-center justify-between">
                    <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider" style="font-family:var(--font-medieval)"><x-icon name="award" class="w-3.5 h-3.5" />Ranking de Loyalty</p>
                    <p class="text-sm font-bold" style="font-family:var(--font-medieval)">{{ number_format($loyalty, 0, ',', '.') }} <span class="text-[9px] uppercase text-muted">pts</span></p>
                </div>
                <form method="POST" data-main-select data-url="{{ route('account.characters.main', '__ID__') }}" class="acc-main-select">
                    @csrf
                    <span class="min-w-0 flex-1">
                        @if ($mainPlayer)
                            <span class="flex items-center gap-1 text-xs font-semibold text-link">{{ $mainPlayer->name }} <x-icon name="lock" class="w-3 h-3 text-goldenrod" /></span>
                            <span class="block text-[10px] text-muted">{{ $mainPlayer->vocation_name }} - Level {{ $mainPlayer->level }} - on {{ $world }}</span>
                        @else
                            <span class="text-xs text-muted">Escolha o personagem que aparece no ranking</span>
                        @endif
                    </span>
                    <x-icon name="chevron-down" class="w-4 h-4 shrink-0" />
                    <select aria-label="Escolher o personagem do ranking de loyalty" data-current="{{ $mainId }}">
                        @foreach ($players as $player)
                            <option value="{{ $player->id }}" @selected($player->id === $mainId)>{{ $player->name }} — {{ $player->vocation_name }} - Level {{ $player->level }} - on {{ $world }}</option>
                        @endforeach
                    </select>
                </form>
            </x-card>

            <div class="space-y-2">
                @foreach ($players as $player)
                    @php($option = $options[$player->id] ?? null)
                    <x-card compact class="flex items-center gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold">
                                <span class="text-link">{{ $player->name }}</span>
                                @if ($option?->main)<span class="ml-1 text-[10px] font-normal text-success">(principal)</span>@endif
                                @if ($option?->hidden)<span class="ml-1 text-[10px] font-normal text-muted">(oculto)</span>@endif
                                @if ($del = $deletions[$player->id] ?? null)<a href="{{ route('account.characters.delete', $player->id) }}" class="ml-1 text-[10px] font-semibold text-danger hover:underline">(exclusão em {{ $del->delete_at->setTimezone(config('app.timezone'))->format('d/m/Y') }})</a>@endif
                                @if (in_array($player->id, $online))
                                    <span class="ml-1 inline-block size-1.5 rounded-full bg-green-500 align-middle" title="Online"></span>
                                @endif
                            </p>
                            <p class="text-[10px] text-muted">{{ $player->vocation_name }} - Level {{ $player->level }} - on {{ $world }}</p>
                        </div>
                        <div class="flex items-center gap-1 text-muted">
                            <span class="h-4 w-px bg-line"></span>
                            @if ($option?->main)
                                <span class="acc-action text-goldenrod" title="Personagem do ranking de loyalty"><x-icon name="award" class="w-3.5 h-3.5" /></span>
                            @else
                                <form method="POST" action="{{ route('account.characters.main', $player->id) }}">
                                    @csrf
                                    <button class="acc-action" title="Usar no ranking de loyalty" aria-label="Usar {{ $player->name }} no ranking de loyalty"><x-icon name="award" class="w-3.5 h-3.5" /></button>
                                </form>
                            @endif
                            <span class="h-4 w-px bg-line"></span>
                            <a href="{{ route('account.characters.edit', $player->id) }}" class="acc-action" title="Editar personagem" aria-label="Editar {{ $player->name }}"><x-icon name="square-pen" class="w-3.5 h-3.5" /></a>
                            <a href="{{ route('account.characters.delete', $player->id) }}" class="acc-action hover:text-danger" title="Excluir personagem" aria-label="Excluir {{ $player->name }}"><x-icon name="trash-2" class="w-3.5 h-3.5" /></a>
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif

        <div class="mt-3 flex justify-end border-t border-line pt-3">
            <x-button size="sm" icon="user-plus" :href="route('account.characters.create')">Criar Personagem</x-button>
        </div>
    </x-panel>
@endsection
