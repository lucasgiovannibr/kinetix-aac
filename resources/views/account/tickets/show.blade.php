@extends('layouts.app')

@section('title', "Ticket #{$ticket->id}")

@section('content')
    <x-status />

    <x-panel :title="'Ticket #'.$ticket->id" icon="ticket">
        <x-back-link :href="route('support')" class="mb-3">Ver Tickets</x-back-link>

        <x-card class="mb-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h3 class="text-sm font-semibold">{{ $ticket->subject }}</h3>
                <x-ticket.status :ticket="$ticket" />
            </div>
            <p class="mt-1 text-[10px] text-muted">
                {{ $ticket->categoryLabel() }}
                @if ($ticket->character_name) · Personagem: <strong>{{ $ticket->character_name }}</strong>@endif
                · Aberto em {{ $ticket->created_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i') }}
            </p>
        </x-card>

        <x-ticket.thread :ticket="$ticket" />

        @if ($ticket->isClosed())
            <x-card as="p" class="mt-4 text-center text-xs text-muted">Este ticket foi fechado. Abra um novo se precisar de ajuda.</x-card>
        @else
            <form method="POST" action="{{ route('account.tickets.reply', $ticket) }}" class="mt-4 space-y-3 border-t border-line pt-4">
                @csrf
                <x-textarea name="body" label="Responder" maxlength="5000" required />
                <div class="flex justify-between gap-2">
                    <x-button variant="secondary" size="lg" form="close-ticket" data-confirm="Fechar este ticket?">Fechar Ticket</x-button>
                    <x-button size="lg" icon="arrow-right">Enviar Resposta</x-button>
                </div>
            </form>
            <form id="close-ticket" method="POST" action="{{ route('account.tickets.close', $ticket) }}">@csrf</form>
        @endif
    </x-panel>
@endsection
