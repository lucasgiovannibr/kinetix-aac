@extends('layouts.admin')

@section('title', 'Ticket #'.$ticket->id)

@php
    $tz = config('app.timezone');
@endphp

@section('header')
    <x-admin.page-header :title="'#'.$ticket->id.' · '.$ticket->subject" :crumbs="['Suporte' => null, 'Tickets' => route('admin.tickets')]">
        <x-slot:badges><x-ticket.status :ticket="$ticket" /></x-slot:badges>
        <x-slot:meta>
            <x-admin.meta icon="tag">{{ $ticket->categoryLabel() }}</x-admin.meta>
            <x-admin.meta icon="calendar">Aberto em {{ $ticket->created_at->setTimezone($tz)->format('d/m/Y H:i') }}</x-admin.meta>
            <x-admin.meta icon="user">{{ $account?->name ?? 'Conta #'.$ticket->account_id }}@if ($ticket->character_name) · {{ $ticket->character_name }}@endif</x-admin.meta>
        </x-slot:meta>
    </x-admin.page-header>
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
        <div class="space-y-4">
            <x-admin.card title="Conversa" icon="messages-square">
                <x-ticket.thread :ticket="$ticket" attachment-route="admin.tickets.attachment" staff-names />
            </x-admin.card>

            <x-admin.card title="Responder" icon="message-square-reply">
                @if ($ticket->isClosed())
                    <x-admin.empty icon="lock">Este ticket está fechado. Para responder, reabra o ticket no quadro Situação.</x-admin.empty>
                @else
                    <form method="POST" action="{{ route('admin.tickets.reply', $ticket) }}" class="space-y-3">
                        @csrf
                        <x-textarea name="body" label="Resposta" rows="6" maxlength="5000" required
                            hint="O jogador vê a resposta assinada como Equipe. Seu nome fica só no painel e no log." />
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <x-form-select name="then" label="Depois de enviar" class="sm:w-64"
                                :options="['answered' => 'Marcar como respondido', 'closed' => 'Fechar o ticket']" selected="answered" />
                            <x-button variant="success" icon="send">Enviar resposta</x-button>
                        </div>
                    </form>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-4">
            <x-admin.card title="Jogador" icon="user">
                <x-table variant="info">
                    <tr>
                        <th>Conta</th>
                        <td>
                            @if ($account && $canViewAccount)
                                <a href="{{ route('admin.players.show', $account->id) }}" class="rt-link font-semibold">{{ $account->name }}</a>
                            @else
                                {{ $account?->name ?? 'Conta #'.$ticket->account_id.' (não existe mais)' }}
                            @endif
                        </td>
                    </tr>
                    <tr><th>Personagem</th><td>{{ $ticket->character_name ?: '—' }}</td></tr>
                    @if ($account?->email && $canViewAccount)
                        <tr><th>E-mail</th><td class="break-all">{{ $account->email }}</td></tr>
                    @endif
                </x-table>
            </x-admin.card>

            <x-admin.card title="Situação" icon="settings-2">
                <form method="POST" action="{{ route('admin.tickets.status', $ticket) }}">
                    @csrf
                    @if ($ticket->isClosed())
                        <input type="hidden" name="status" value="open">
                        <p class="mb-2 text-xs">Este ticket está fechado. O jogador não pode mais responder.</p>
                        <x-button variant="secondary" size="sm" icon="rotate-ccw" block>Reabrir ticket</x-button>
                    @else
                        <input type="hidden" name="status" value="closed">
                        <p class="mb-2 text-xs">Fechar sem responder (ex.: duplicado ou resolvido no jogo).</p>
                        <x-button variant="secondary" size="sm" icon="lock" block data-confirm="Fechar o ticket #{{ $ticket->id }} sem responder?">Fechar ticket</x-button>
                    @endif
                </form>
            </x-admin.card>

            @if ($otherTickets->isNotEmpty())
                <x-admin.card title="Outros tickets da conta" icon="history">
                    <ul class="space-y-1.5 text-xs">
                        @foreach ($otherTickets as $other)
                            <li class="flex items-center justify-between gap-2">
                                <a href="{{ route('admin.tickets.show', $other) }}" class="rt-link truncate">#{{ $other->id }} {{ $other->subject }}</a>
                                <x-ticket.status :ticket="$other" />
                            </li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif
        </div>
    </div>
@endsection
