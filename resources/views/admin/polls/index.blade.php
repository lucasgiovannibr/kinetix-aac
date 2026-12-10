@extends('layouts.admin')

@section('title', 'Enquetes')

@section('header')
    <x-admin.page-header title="Enquetes" :crumbs="['Conteúdo' => null]" description="Votações abertas aos jogadores no site.">
        <x-slot:actions>
            <x-button variant="success" size="sm" :href="route('admin.polls.create')" icon="plus">Nova enquete</x-button>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                <x-admin.chip :href="route('admin.polls')" :active="$status === ''" :count="$counts['']">Todas</x-admin.chip>
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.polls', ['status' => $key])" :active="$status === $key" :count="$counts[$key] ?? 0">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($polls->isEmpty())
            <x-admin.empty icon="vote">Nenhuma enquete encontrada.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Situação</th>
                        <th>Período</th>
                        <th class="text-right">Votos</th>
                        <th class="text-right">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($polls as $poll)
                        <tr data-href="{{ route('admin.polls.show', $poll) }}" class="cursor-pointer">
                            <td class="max-w-md">
                                <a href="{{ route('admin.polls.show', $poll) }}" class="rt-link font-semibold">{{ $poll->title }}</a>
                                @if ($poll->min_level > 0)<span class="block text-[10px] text-muted">Level {{ $poll->min_level }}+ para votar</span>@endif
                            </td>
                            <td><x-badge :variant="$poll->statusVariant()" soft>{{ $poll->statusLabel() }}</x-badge></td>
                            <td class="whitespace-nowrap">
                                {{ $poll->starts_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                <span class="text-muted">até</span>
                                {{ $poll->ends_at->setTimezone(config('app.timezone'))->format('d/m/Y H:i') }}
                            </td>
                            <td class="text-right">{{ number_format($poll->votes_count, 0, ',', '.') }}</td>
                            <td class="whitespace-nowrap text-right">
                                <x-button size="sm" :href="route('admin.polls.show', $poll)" icon="chart-bar">Resultado</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($polls->hasPages())
            <x-slot:footer><x-pagination :paginator="$polls" label="enquetes" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
