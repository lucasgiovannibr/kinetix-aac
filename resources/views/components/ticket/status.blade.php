@props(['ticket'])
{{--
    Props:
    ticket: App\Models\Ticket

    Selo do status do ticket (aberto, respondido, fechado).

    <x-ticket.status :ticket="$ticket" />
--}}
<x-badge :variant="$ticket->statusVariant()" {{ $attributes }}>{{ $ticket->statusLabel() }}</x-badge>
