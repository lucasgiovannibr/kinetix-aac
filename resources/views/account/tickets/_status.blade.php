<x-badge :variant="match ($ticket->status) { 'open' => 'warning', 'answered' => 'success', default => 'neutral' }">{{ $ticket->statusLabel() }}</x-badge>
