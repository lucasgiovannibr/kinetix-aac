@extends('layouts.admin')

@section('title', 'Aprovações de coins')

@section('header')
    <x-admin.page-header title="Aprovações de coins" :crumbs="['Financeiro' => null, 'Coins' => route('admin.coins')]"
        :description="$threshold > 0
            ? 'Ajustes manuais a partir de '.App\Support\DisplayNumber::format($threshold).' coins (dar ou tirar) só valem depois que outra pessoa da equipe aprova. Quem pediu não aprova o próprio pedido.'
            : 'A aprovação de ajustes de coins está desligada (OT_ADMIN_COINS_APPROVAL=0): todo ajuste vale na hora.'" />
@endsection

@section('content')
    <x-alert error="approval" />

    <x-admin.card title="Esperando aprovação" icon="badge-check" flush>
        @if ($pending->isEmpty())
            <x-admin.empty icon="badge-check">Nenhum ajuste esperando aprovação.</x-admin.empty>
        @else
            <ul class="divide-y divide-line">
                @foreach ($pending as $approval)
                    @php($mine = $approval->requested_by === auth()->id())
                    <li class="space-y-2 p-3 text-xs">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <a href="{{ route('admin.players.show', ['account' => $approval->account_id, 'tab' => 'coins']) }}" class="rt-link text-sm font-semibold">{{ $approval->account_name }}</a>
                                <span class="text-muted">· conta {{ $approval->account_id }}</span>
                                <p class="mt-0.5 text-muted">Pedido por <strong class="text-ink">{{ $approval->requester?->name ?? 'equipe' }}</strong> · <x-date :value="$approval->created_at" format="relative" /></p>
                            </div>
                            <x-admin.coin-change :amount="$approval->amount" :type="$approval->coinTypeLabel()" class="text-base" />
                        </div>
                        <p class="rounded bg-surface/40 px-2 py-1.5"><span class="text-muted">Motivo:</span> {{ $approval->reason }}</p>

                        @if ($mine)
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($approverCounts[$approval->id] === 0)
                                    <x-alert type="warning" class="w-full">Ninguém além de você tem permissão para dar coins, então ninguém pode aprovar este pedido. Dê a permissão a outra pessoa da equipe ou cancele o pedido.</x-alert>
                                @else
                                    <span class="text-muted">Você pediu. Outra pessoa da equipe precisa aprovar.</span>
                                @endif
                                <form method="POST" action="{{ route('admin.coins.approvals.cancel', $approval) }}" class="ml-auto" data-confirm="Cancelar este pedido? Nada muda na conta.">
                                    @csrf
                                    <x-button variant="secondary" size="sm" icon="x">Cancelar pedido</x-button>
                                </form>
                            </div>
                        @elseif ($canDecide)
                            <div class="flex flex-wrap items-start gap-2">
                                <form method="POST" action="{{ route('admin.coins.approvals.approve', $approval) }}"
                                    data-confirm="{{ ($approval->amount > 0 ? 'Dar ' : 'Tirar ').App\Support\DisplayNumber::format(abs($approval->amount)).' coins '.($approval->amount > 0 ? 'para ' : 'de ').$approval->account_name.'? Vale na hora.' }}"
                                    data-confirm-button="Aprovar" data-confirm-variant="success">
                                    @csrf
                                    <x-button variant="success" size="sm" icon="check">Aprovar</x-button>
                                </form>
                                <x-disclosure title="Recusar" class="min-w-0 flex-1">
                                    <form method="POST" action="{{ route('admin.coins.approvals.reject', $approval) }}" class="space-y-2">
                                        @csrf
                                        <x-field name="note" :id="'note-'.$approval->id" label="Por que recusar?" maxlength="200" mark="optional" hint="Fica no log de auditoria." />
                                        <x-button variant="danger" size="sm" icon="ban">Recusar pedido</x-button>
                                    </form>
                                </x-disclosure>
                            </div>
                        @else
                            <p class="text-muted">Só quem tem a permissão de dar coins pode aprovar ou recusar.</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-admin.card>

    <x-admin.card title="Decididos" icon="history" flush>
        @if ($history->isEmpty())
            <x-admin.empty icon="history">Nenhum pedido decidido ainda.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead>
                    <tr><th>Quando</th><th>Conta</th><th class="text-right">Ajuste</th><th>Situação</th><th>Pedido por</th><th>Decidido por</th><th>Motivo</th></tr>
                </thead>
                <tbody>
                    @foreach ($history as $approval)
                        <tr>
                            <td class="whitespace-nowrap"><x-date :value="$approval->decided_at" /></td>
                            <td><a href="{{ route('admin.players.show', ['account' => $approval->account_id, 'tab' => 'coins']) }}" class="rt-link">{{ $approval->account_name }}</a></td>
                            <td class="text-right"><x-admin.coin-change :amount="$approval->amount" /></td>
                            <td><x-badge :variant="$approval->statusVariant()" soft>{{ $approval->statusLabel() }}</x-badge></td>
                            <td>{{ $approval->requester?->name ?? '—' }}</td>
                            <td>{{ $approval->decider?->name ?? '—' }}</td>
                            <td class="max-w-xs whitespace-normal text-muted">
                                {{ $approval->reason }}
                                @if ($approval->decision_note)
                                    <span class="block text-danger">Recusa: {{ $approval->decision_note }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($history->hasPages())
            <x-slot:footer><x-pagination :paginator="$history" label="pedidos" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
