@extends('layouts.admin')

@section('title', 'Banimentos')

@php($fmt = fn ($date) => $date ? $date->format('d/m/Y H:i') : '—')

@section('header')
    <x-admin.page-header title="Banimentos" :crumbs="['Jogadores' => null]"
        description="Punições gravadas no servidor. Para banir uma conta ou bloquear um nome, abra a ficha da conta, aba Segurança." />
@endsection

@section('content')
    @if ($tab === 'ips')
        <x-admin.card title="Banir IP" icon="network">
            <form method="POST" action="{{ route('admin.bans.ip') }}" class="grid grid-cols-1 items-end gap-3 md:grid-cols-[1fr_1.5fr_1.5fr_1fr_auto]"
                data-confirm="Banir este IP? Todos que entram por ele ficam bloqueados, inclusive quem divide a mesma internet.">
                @csrf
                <x-field name="ip" label="IP" placeholder="200.100.50.25" mark="required" required />
                <x-form-select name="reason" label="Motivo" :options="$reasons" placeholder="Escolha o motivo" mark="required" required />
                <x-field name="details" label="Detalhe" maxlength="200" mark="optional" />
                <x-form-select name="days" label="Duração" :options="$durations" selected="7" />
                <x-button variant="danger" icon="gavel">Banir IP</x-button>
            </form>
        </x-admin.card>
    @endif

    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($tabs as $key => $label)
                    <x-admin.chip :href="route('admin.bans', ['tab' => $key])" :active="$tab === $key" :count="$counts[$key] ?? null">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($rows->isEmpty())
            <x-admin.empty icon="gavel">{{ match ($tab) { 'ips' => 'Nenhum IP banido.', 'namelocks' => 'Nenhum nome bloqueado.', 'history' => 'Nenhum banimento encerrado.', default => 'Nenhuma conta banida.' } }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr>
                        <th>{{ match ($tab) { 'ips' => 'IP', 'namelocks' => 'Personagem', default => 'Conta' } }}</th>
                        <th>Motivo</th>
                        <th>Desde</th>
                        @if ($tab !== 'namelocks')<th>{{ $tab === 'history' ? 'Terminou' : 'Até' }}</th>@endif
                        <th>Por</th>
                        @if ($tab !== 'history')<th>Retirar</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>
                                @if ($tab === 'ips')
                                    <a href="{{ route('admin.players', ['q' => $row->ip_text]) }}" class="rt-link font-semibold" title="Contas que entraram por este IP">{{ $row->ip_text }}</a>
                                @elseif ($tab === 'namelocks')
                                    <a href="{{ route('admin.players.show', ['account' => $row->account_id, 'tab' => 'security']) }}" class="rt-link font-semibold">{{ $row->name }}</a>
                                @else
                                    <a href="{{ route('admin.players.show', ['account' => $row->account_id, 'tab' => 'security']) }}" class="rt-link font-semibold">{{ $row->account_name ?? '#'.$row->account_id }}</a>
                                @endif
                            </td>
                            <td class="max-w-xs whitespace-normal text-[11px]">{{ $row->reason ?: '—' }}</td>
                            <td class="whitespace-nowrap text-[11px]">{{ $fmt($row->since) }}</td>
                            @if ($tab !== 'namelocks')
                                <td class="whitespace-nowrap text-[11px]">
                                    @if ($row->until){{ $fmt($row->until) }}@else<x-badge variant="danger" soft>Permanente</x-badge>@endif
                                </td>
                            @endif
                            <td class="text-[11px]">{{ $row->banned_by_name ?? '—' }}</td>
                            @if ($tab !== 'history')
                                <td>
                                    <form method="POST" class="flex items-center gap-1.5" data-confirm="Retirar esta punição?"
                                        action="{{ match ($tab) { 'ips' => route('admin.bans.ip.remove', $row->ip), 'namelocks' => route('admin.namelocks.remove', $row->player_id), default => route('admin.players.unban', $row->account_id) } }}">
                                        @csrf
                                        <x-input name="unban_reason" maxlength="255" required placeholder="Motivo" aria-label="Motivo para retirar" class="w-40" />
                                        <x-button variant="secondary" size="sm" icon="lock-open" aria-label="Retirar" />
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($rows->hasPages())
                <x-pagination :paginator="$rows" label="banimentos" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Quem é banido enquanto está dentro do jogo continua até sair: o bloqueio vale a partir do próximo login. Banimentos vencidos o servidor move para o histórico ao reiniciar.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
