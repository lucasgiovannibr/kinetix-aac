@extends('layouts.admin')

@section('title', 'Tickets')

@section('header')
    <x-admin.page-header title="Tickets" :crumbs="['Suporte' => null]" description="Pedidos de ajuda dos jogadores. Na fila, quem espera há mais tempo aparece primeiro." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.tickets', array_filter(['status' => $key, 'category' => $category, 'search' => $search]))" :active="$status === $key && ! $late" :count="$counts[$key] ?? 0" :alert="$key === 'open'">{{ $label }}</x-admin.chip>
                    @if ($key === 'open')
                        <x-admin.chip :href="route('admin.tickets', array_filter(['late' => 1, 'category' => $category, 'search' => $search]))" :active="$late" :count="$lateCount" alert>Há mais de 24 h</x-admin.chip>
                    @endif
                @endforeach
                <x-admin.chip :href="route('admin.tickets', array_filter(['status' => 'all', 'category' => $category, 'search' => $search]))" :active="$status === ''" :count="$counts->sum()">Todos</x-admin.chip>
            </div>
            <form method="GET" action="{{ route('admin.tickets') }}" role="search" class="flex flex-wrap items-center gap-1.5">
                <input type="hidden" name="status" value="{{ $status === '' ? 'all' : $status }}">
                @if ($late)<input type="hidden" name="late" value="1">@endif
                <x-select name="category" :options="$categories" :selected="$category" placeholder="Todas as categorias" aria-label="Categoria" class="w-44" />
                <x-input type="search" name="search" :value="$search" maxlength="60" placeholder="Número, título, conta ou personagem" aria-label="Busca" class="w-56" />
                <x-button size="sm" icon="search" class="h-[30px]" aria-label="Filtrar" />
            </form>
        </x-slot:actions>

        @if ($tickets->isEmpty())
            <x-admin.empty icon="life-buoy">{{ $status === 'open' && $search === '' && $category === '' ? ($late ? 'Nenhum ticket esperando há mais de 24 horas.' : 'Nenhum ticket esperando resposta.') : 'Nenhum ticket encontrado.' }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Assunto</th>
                        <th>Conta</th>
                        <th>Situação</th>
                        <th>Última mensagem</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($tickets as $ticket)
                        <tr data-href="{{ route('admin.tickets.show', $ticket) }}" class="cursor-pointer">
                            <td class="text-muted">{{ $ticket->id }}</td>
                            <td class="max-w-md">
                                <a href="{{ route('admin.tickets.show', $ticket) }}" class="rt-link font-semibold">{{ $ticket->subject }}</a>
                                <span class="block text-[10px] text-muted">{{ $ticket->categoryLabel() }}@if ($ticket->character_name) · {{ $ticket->character_name }}@endif</span>
                            </td>
                            <td>{{ $accounts[$ticket->account_id] ?? '#'.$ticket->account_id }}</td>
                            <td><x-ticket.status :ticket="$ticket" /></td>
                            <td class="whitespace-nowrap" title="{{ $ticket->last_reply_at?->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}">
                                {{ $ticket->last_reply_at?->locale('pt_BR')->diffForHumans() ?? '—' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($tickets->hasPages())
            <x-slot:footer><x-pagination :paginator="$tickets" label="tickets" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
