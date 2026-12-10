@extends('layouts.admin')

@section('title', 'Fila de denúncias')

@section('header')
    <x-admin.page-header title="Fila de denúncias" :crumbs="['Suporte' => null]"
        description="Denúncias em aberto (do jogo e do site) juntas pelo personagem denunciado. Abra o caso, decida uma vez e todas as pessoas que denunciaram recebem a resposta." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.reports') }}" class="ml-auto flex gap-1.5">
                <x-select name="violation" :options="$violations" :selected="$violation" placeholder="Todas as violações" aria-label="Violação" class="w-64" />
                <x-button size="sm" icon="search" class="h-[30px]" aria-label="Filtrar" />
            </form>
        </x-slot:actions>

        @if ($groups->isEmpty())
            <x-admin.empty icon="flag">Nenhuma denúncia em aberto{{ $violation ? ' com essa violação' : '' }}.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr><th>Denunciado</th><th class="text-right">Denúncias</th><th>Violações</th><th>Antecedentes</th><th>Última denúncia</th></tr>
                </thead>
                <tbody>
                    @foreach ($groups as $group)
                        <tr data-href="{{ route('admin.reports.show', ['name' => $group->name]) }}">
                            <td>
                                <a href="{{ route('admin.reports.show', ['name' => $group->name]) }}" class="rt-link font-semibold">{{ $group->name }}</a>
                                <span class="mt-0.5 flex flex-wrap gap-1">
                                    @if (! $group->player)
                                        <x-badge variant="neutral" soft>Personagem não existe mais</x-badge>
                                    @else
                                        <span class="text-[10px] text-muted">Nível {{ $group->player->level }}</span>
                                        @if ($group->player->online)<x-badge variant="success" soft>Online</x-badge>@endif
                                        @if ($group->banned)<x-badge variant="danger" soft icon="gavel">Banida</x-badge>@endif
                                    @endif
                                </span>
                            </td>
                            <td class="text-right">
                                <x-badge :variant="$group->reports >= $hot ? 'danger' : 'neutral'" :soft="$group->reports < $hot">{{ $group->reports }}</x-badge>
                                <span class="block text-[10px] text-muted">de {{ $group->reporters }} {{ $group->reporters === 1 ? 'pessoa' : 'pessoas' }}</span>
                            </td>
                            <td class="max-w-xs whitespace-normal">
                                @foreach ($group->violations as $key => $total)
                                    <x-badge variant="warning" soft class="mb-0.5">{{ $violations[$key] ?? $key }} · {{ $total }}</x-badge>
                                @endforeach
                            </td>
                            <td class="text-[11px]">
                                @if ($group->pastBans || $group->pastReports)
                                    @if ($group->pastBans)<span class="block text-danger">{{ $group->pastBans }} banimento(s) antes</span>@endif
                                    @if ($group->pastReports)<span class="block text-muted">{{ $group->pastReports }} denúncia(s) já encerrada(s)</span>@endif
                                @else
                                    <span class="text-muted">Nenhum</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-[11px]">{{ $group->last->format('d/m/Y H:i') }}<span class="block text-muted">{{ $group->last->locale('pt_BR')->diffForHumans() }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($groups->hasPages())
                <x-pagination :paginator="$groups" label="denunciados" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Ordem: mais pessoas diferentes denunciando primeiro. Vermelho: {{ $hot }} ou mais denúncias em aberto.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
