@extends('layouts.app')

@section('title', 'Meus Tickets')

@section('content')
    <x-status />

    <x-panel title="Tickets de Suporte" icon="ticket">
        <x-card as="form" method="GET" action="{{ route('support') }}" class="mb-3 grid grid-cols-2 sm:grid-cols-[1fr_1fr_1fr_1fr_auto] gap-2 items-end">
            <div>
                <label for="f-cat" class="block text-[10px] text-[var(--text-muted)] mb-0.5">Categoria</label>
                <x-select id="f-cat" name="category"><option value="">Todas as Categorias</option>@foreach (\App\Models\Ticket::CATEGORIES as $k => $l)<option value="{{ $k }}" @selected($category === $k)>{{ $l }}</option>@endforeach</x-select>
            </div>
            <div>
                <label for="f-status" class="block text-[10px] text-[var(--text-muted)] mb-0.5">Status</label>
                <x-select id="f-status" name="status"><option value="">Todos os Status</option>@foreach (\App\Models\Ticket::STATUSES as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</x-select>
            </div>
            <div>
                <label for="f-sort" class="block text-[10px] text-[var(--text-muted)] mb-0.5">Ordenar por</label>
                <x-select id="f-sort" name="sort">@foreach (\App\Http\Controllers\TicketController::SORTS as $k => $l)<option value="{{ $k }}" @selected($sort === $k)>{{ $l }}</option>@endforeach</x-select>
            </div>
            <div>
                <label for="f-dir" class="block text-[10px] text-[var(--text-muted)] mb-0.5">Direção</label>
                <x-select id="f-dir" name="dir"><option value="desc">Decrescente</option><option value="asc" @selected($dir === 'asc')>Crescente</option></x-select>
            </div>
            <x-button size="sm" class="h-[30px] col-span-2 sm:col-span-1">Aplicar Filtros</x-button>
        </x-card>

        <x-card class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <p class="text-[11px]">Precisa de ajuda? Crie um ticket de suporte e nossa equipe o ajudará o mais rápido possível.</p>
            <x-button size="sm" :href="route('account.tickets.create')"><span class="text-sm leading-none">+</span>Novo Ticket</x-button>
        </x-card>
        <p class="mb-2 text-right text-[11px] text-[var(--text-muted)]">Resultados: {{ $tickets->total() }}</p>

        @if ($tickets->isEmpty())
            <div class="py-6 text-center text-xs text-[var(--text-muted)]">
                <x-icon name="ticket" class="w-7 h-7 mx-auto mb-2 opacity-60" />
                Nenhum ticket encontrado.
                @if (! $status && ! $category && $tickets->total() === 0)
                    <div class="mt-2"><x-button size="sm" :href="route('account.tickets.create')"><span class="text-sm leading-none">+</span>Criar Seu Primeiro Ticket</x-button></div>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="rt-table rt-table-striped">
                    <thead><tr><th class="w-14">#</th><th>Assunto</th><th>Categoria</th><th>Atualizado</th><th class="text-right">Situação</th></tr></thead>
                    <tbody>
                        @foreach ($tickets as $ticket)
                            <tr class="cursor-pointer" onclick="location.href='{{ route('account.tickets.show', $ticket) }}'">
                                <td class="text-[var(--text-muted)]">#{{ $ticket->id }}</td>
                                <td><a href="{{ route('account.tickets.show', $ticket) }}" class="rt-link font-semibold">{{ $ticket->subject }}</a></td>
                                <td>{{ $ticket->categoryLabel() }}</td>
                                <td class="whitespace-nowrap text-[11px]">{{ $ticket->updated_at->locale('pt_BR')->translatedFormat('d \d\e M. \d\e Y, H:i') }}</td>
                                <td class="text-right">@include('account.tickets._status')</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($tickets->hasPages())
                <nav class="mt-3 flex items-center justify-between border-t border-[var(--box-inner-border)] pt-3">
                    <x-button :href="$tickets->previousPageUrl()" :disabled="$tickets->onFirstPage()" type="button">Anterior</x-button>
                    <span class="text-xs text-[var(--text-muted)]">{{ $tickets->currentPage() }} / {{ $tickets->lastPage() }}</span>
                    <x-button :href="$tickets->nextPageUrl()" :disabled="! $tickets->hasMorePages()" type="button">Próxima</x-button>
                </nav>
            @endif
        @endif
    </x-panel>
@endsection
