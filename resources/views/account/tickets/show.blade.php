@extends('layouts.app')

@section('title', "Ticket #{$ticket->id}")

@section('content')
    <x-panel :title="'Ticket #'.$ticket->id" icon="ticket">
        <x-status />
        @if ($links['back'])
            <x-back-link :href="$links['back']" class="mb-3">Ver Tickets</x-back-link>
        @else
            <x-alert type="info" class="mb-3">Guarde o link desta página: é por ele que você acompanha o pedido. Também o enviamos para {{ $ticket->guest_email }}.</x-alert>
        @endif

        <x-card class="mb-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h3 class="text-sm font-semibold">{{ $ticket->subject }}</h3>
                <x-ticket.status :ticket="$ticket" />
            </div>
            <p class="mt-1 text-[10px] text-muted">
                {{ $ticket->categoryLabel() }}
                @if ($ticket->character_name) · Personagem: <strong>{{ $ticket->character_name }}</strong>@endif
                @if ($ticket->reported_name) · Denunciado: <strong>{{ $ticket->reported_name }}</strong>@endif
                · Aberto em {{ $ticket->created_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i') }}
            </p>
            @if ($ticket->detailRows() || $ticket->shopOrder)
                <x-table variant="info" class="mt-2">
                    @foreach ($ticket->detailRows() as $label => $value)
                        <tr><th>{{ $label }}</th><td class="whitespace-pre-line">{{ $value }}</td></tr>
                    @endforeach
                    @if ($ticket->shopOrder)
                        <tr><th>Pedido</th><td>#{{ $ticket->shopOrder->id }} · {{ $ticket->shopOrder->product_name }}</td></tr>
                    @endif
                </x-table>
            @endif
        </x-card>

        @if ($ticket->merged_into_id && $links['back'])
            <x-alert type="info" icon="git-merge" class="mb-3">Este ticket foi juntado ao <a href="{{ route('account.tickets.show', $ticket->merged_into_id) }}" class="rt-link font-semibold">ticket #{{ $ticket->merged_into_id }}</a>: a conversa continua por lá.</x-alert>
        @endif
        @if ($ticket->knownIssue)
            <x-support.known-issues :issues="collect([$ticket->knownIssue])" class="mb-3" />
        @endif

        <x-ticket.thread :ticket="$ticket" :attachment-route="$links['attachmentRoute']" :attachment-params="$links['attachmentParams']" />

        @if ($ticket->isClosed())
            <x-card as="p" class="mt-4 text-center text-xs text-muted">Este ticket foi fechado. Abra um novo se precisar de ajuda.</x-card>
            <x-ticket.rating :ticket="$ticket" :action="$links['rate']" class="mt-3" />
        @else
            @if ($closesAt = $ticket->autoClosesAt())
                <x-alert type="info" class="mt-4">A equipe respondeu. Se ainda precisar de ajuda, responda até {{ $closesAt->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i') }}: depois disso o ticket fecha sozinho.</x-alert>
            @endif
            <form method="POST" action="{{ $links['reply'] }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-line pt-4">
                @csrf
                <x-textarea name="body" label="Responder" maxlength="5000" required />
                <x-ticket.attach />
                <div class="flex justify-between gap-2">
                    @if ($links['close'])
                        <x-button variant="secondary" size="lg" form="close-ticket" data-confirm="Fechar este ticket?">Fechar Ticket</x-button>
                    @endif
                    <x-button size="lg" icon="arrow-right" class="ml-auto">Enviar Resposta</x-button>
                </div>
            </form>
            @if ($links['close'])
                <form id="close-ticket" method="POST" action="{{ $links['close'] }}">@csrf</form>
            @endif
        @endif
    </x-panel>
@endsection
