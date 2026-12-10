@props(['ticket'])
{{--
    Prioridade do ticket e, quando ele aguarda a equipe, quanto falta para o prazo de resposta (ou há quanto
    tempo estourou).

    Props:
    ticket: App\Models\Ticket

    <x-ticket.deadline :ticket="$ticket" />
--}}
@php($due = $ticket->dueAt())
<span {{ $attributes->class('inline-flex flex-wrap items-center gap-1.5') }}>
    <x-badge :variant="$ticket->priorityVariant()" soft>{{ $ticket->priorityLabel() }}</x-badge>
    @if ($due)
        <span @class(['text-[11px]', 'font-semibold text-danger' => $due->isPast(), 'text-muted' => ! $due->isPast()]) title="Prazo: {{ $due->format('d/m/Y H:i') }}">
            {{ $due->isPast() ? 'atrasado '.$due->locale('pt_BR')->diffForHumans(['parts' => 1]) : 'vence '.$due->locale('pt_BR')->diffForHumans(['parts' => 1]) }}
        </span>
    @endif
</span>
