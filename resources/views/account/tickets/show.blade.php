@extends('layouts.app')

@section('title', "Ticket #{$ticket->id}")

@section('content')
    <x-status />

    <x-panel :title="'Ticket #'.$ticket->id" icon="ticket">
        <x-back-link :href="route('support')" class="mb-3">Ver Tickets</x-back-link>

        <x-card class="mb-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h3 class="text-sm font-semibold">{{ $ticket->subject }}</h3>
                @include('account.tickets._status')
            </div>
            <p class="mt-1 text-[10px] text-[var(--text-muted)]">
                {{ $ticket->categoryLabel() }}
                @if ($ticket->character_name) · Personagem: <strong>{{ $ticket->character_name }}</strong>@endif
                · Aberto em {{ $ticket->created_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i') }}
            </p>
        </x-card>

        <div class="space-y-3">
            @foreach ($ticket->messages as $message)
                <div class="tk-msg {{ $message->from_staff ? 'tk-msg-staff' : '' }}">
                    <div class="mb-1 flex items-center justify-between gap-2 text-[10px]">
                        <span class="flex items-center gap-1 font-semibold">
                            <x-icon :name="$message->from_staff ? 'shield-check' : 'user'" class="w-3 h-3" />
                            {{ $message->from_staff ? 'Equipe' : $message->author }}
                        </span>
                        <span class="text-[var(--text-muted)]">{{ $message->created_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i') }}</span>
                    </div>
                    <div class="whitespace-pre-line text-xs leading-relaxed">{{ $message->body }}</div>
                    @if ($message->attachments->isNotEmpty())
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($message->attachments as $file)
                                <a href="{{ route('account.tickets.attachment', [$ticket->id, $file->id]) }}" target="_blank" rel="noopener" class="tk-thumb" title="{{ $file->original_name }}">
                                    <img src="{{ route('account.tickets.attachment', [$ticket->id, $file->id]) }}" alt="{{ $file->original_name }}" loading="lazy">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($ticket->isClosed())
            <x-card as="p" class="mt-4 text-center text-xs text-[var(--text-muted)]">Este ticket foi fechado. Abra um novo se precisar de ajuda.</x-card>
        @else
            <form method="POST" action="{{ route('account.tickets.reply', $ticket) }}" class="mt-4 space-y-3 border-t border-[var(--box-inner-border)] pt-4">
                @csrf
                <label for="body" class="rt-label">Responder</label>
                <textarea id="body" name="body" rows="4" maxlength="5000" class="rt-input resize-y" required>{{ old('body') }}</textarea>
                @error('body')<p class="text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                <div class="flex justify-between gap-2">
                    <x-button variant="secondary" size="lg" form="close-ticket" onclick="return confirm('Fechar este ticket?')">Fechar Ticket</x-button>
                    <x-button size="lg" icon="arrow-right">Enviar Resposta</x-button>
                </div>
            </form>
            <form id="close-ticket" method="POST" action="{{ route('account.tickets.close', $ticket) }}">@csrf</form>
        @endif
    </x-panel>
@endsection
