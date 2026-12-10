@props(['ticket', 'attachmentRoute' => 'account.tickets.attachment', 'attachmentParams' => [], 'staffNames' => false])
{{--
    Conversa de um ticket (mensagens em ordem, com anexos de imagem).

    Props:
    ticket: App\Models\Ticket com messages.attachments carregados
    attachmentRoute: rota que serve o anexo, recebe ticket e attachment (jogador: account.tickets.attachment; equipe: admin.tickets.attachment)
    attachmentParams: parâmetros a mais da rota do anexo (visitante: ['token' => ...])
    staffNames: true mostra quem da equipe respondeu; false mostra só "Equipe" (visão do jogador)
    Notas internas (internal) aparecem com fundo amarelo tracejado; a visão do jogador nunca as carrega.

    <x-ticket.thread :ticket="$ticket" />
    <x-ticket.thread :ticket="$ticket" attachment-route="admin.tickets.attachment" staff-names />
--}}
<div {{ $attributes->class('space-y-3') }}>
    @foreach ($ticket->messages as $message)
        <div @class(['tk-msg', 'tk-msg-staff' => $message->from_staff && ! $message->internal, 'tk-msg-note' => $message->internal])>
            <div class="mb-1 flex items-center justify-between gap-2 text-[10px]">
                <span class="flex items-center gap-1 font-semibold">
                    <x-icon :name="$message->internal ? 'sticky-note' : ($message->from_staff ? 'shield-check' : 'user')" class="w-3 h-3" />
                    @if ($message->internal)
                        <span title="Só a equipe vê esta nota">Nota interna</span> <span class="font-normal text-muted">({{ $message->author }})</span>
                    @elseif ($message->from_staff)
                        Equipe
                        @if ($staffNames)<span class="font-normal text-muted">({{ $message->author }})</span>@endif
                    @else
                        {{ $message->author }}
                    @endif
                </span>
                <span class="text-muted">{{ $message->created_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i') }}</span>
            </div>
            <div class="whitespace-pre-line text-xs leading-relaxed">{{ $message->body }}</div>
            @if ($message->attachments->isNotEmpty())
                <div class="mt-2 flex flex-wrap gap-2">
                    @foreach ($message->attachments as $file)
                        <a href="{{ route($attachmentRoute, ['ticket' => $ticket->id, 'attachment' => $file->id] + $attachmentParams) }}" target="_blank" rel="noopener" class="tk-thumb" title="{{ $file->original_name }}">
                            <img src="{{ route($attachmentRoute, ['ticket' => $ticket->id, 'attachment' => $file->id] + $attachmentParams) }}" alt="{{ $file->original_name }}" loading="lazy">
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    @endforeach
</div>
