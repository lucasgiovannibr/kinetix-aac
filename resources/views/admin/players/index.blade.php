@extends('layouts.admin')

@section('title', 'Contas')

@section('header')
    <x-admin.page-header title="Contas" :crumbs="['Jogadores' => null]" description="Busque pelo número ou nome da conta, e-mail ou nome de um personagem." />
@endsection

@section('content')
    <x-admin.card :title="$search !== '' ? 'Resultado da busca' : 'Contas mais recentes'" icon="users" flush>
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.players') }}" role="search" class="flex items-center gap-1.5">
                <x-input type="search" name="q" :value="$search" maxlength="60" placeholder="Sir Test, tester@example.com, 42" aria-label="Buscar conta" class="w-64 max-w-full" autofocus />
                <x-button size="sm" icon="search" class="h-[30px]">Buscar</x-button>
            </form>
        </x-slot:actions>

        @if ($accounts->isEmpty())
            <x-admin.empty icon="user-search">Nenhuma conta encontrada.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th class="text-right">Nº</th>
                        <th>Conta</th>
                        <th>E-mail</th>
                        <th>Personagem principal</th>
                        <th class="text-right">Personagens</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($accounts as $a)
                        <tr data-href="{{ route('admin.players.show', $a->id) }}" class="cursor-pointer">
                            <td class="text-right text-muted">{{ $a->id }}</td>
                            <td><a href="{{ route('admin.players.show', $a->id) }}" class="rt-link font-semibold">{{ $a->name }}</a></td>
                            <td>{{ $a->email ?: '—' }}</td>
                            <td>{{ $a->main_character ?? '—' }}</td>
                            <td class="text-right">{{ $a->characters }}</td>
                            <td class="whitespace-nowrap">
                                @if ($a->banned)<x-badge variant="danger" soft>Banida</x-badge>@endif
                                @if ($a->premdays > 0)<x-badge variant="gold" soft>VIP</x-badge>@endif
                                @if (! $a->banned && $a->premdays <= 0)<span class="text-muted">—</span>@endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($accounts->hasPages())
            <x-slot:footer><x-pagination :paginator="$accounts" label="contas" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
