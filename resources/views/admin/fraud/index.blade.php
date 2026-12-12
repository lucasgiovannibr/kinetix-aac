@extends('layouts.admin')

@section('title', 'Antifraude')

@section('header')
    <x-admin.page-header title="Antifraude" :crumbs="['Financeiro' => null]"
        description="Situações suspeitas achadas pelas regras automáticas (a cada 15 minutos). Investigue, congele a conta se precisar e encerre o alerta.">
        <x-slot:actions>
            <form method="POST" action="{{ route('admin.fraud.scan') }}">
                @csrf
                <x-button variant="secondary" size="sm" icon="refresh-cw">Verificar agora</x-button>
            </form>
        </x-slot:actions>
    </x-admin.page-header>
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($statuses as $key => $label)
                    <x-admin.chip :href="route('admin.fraud', array_filter(['status' => $key, 'rule' => $rule]))" :active="$status === $key" :count="$counts[$key] ?? 0" :alert="$key === 'open'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.fraud') }}" class="flex gap-1.5">
                <input type="hidden" name="status" value="{{ $status }}">
                <x-select name="rule" :options="$rules" :selected="$rule" placeholder="Todas as regras" aria-label="Regra" class="w-60" />
                <x-button size="sm" icon="search" class="h-[30px]" aria-label="Filtrar" />
            </form>
        </x-slot:actions>

        @if ($alerts->isEmpty())
            <x-admin.empty icon="shield-check">{{ $status === 'open' ? 'Nenhum alerta em aberto.' : 'Nenhum alerta nesta situação.' }}</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>Alerta</th><th>Conta</th><th>Detalhes</th><th>{{ $status === 'open' ? 'Encerrar' : 'Encerrado' }}</th></tr></thead>
                <tbody>
                    @foreach ($alerts as $alert)
                        <tr>
                            <td class="max-w-sm whitespace-normal align-top">
                                <x-badge :variant="$alert->severity" soft>{{ $alert->severityLabel() }}</x-badge>
                                <span class="mt-1 block font-semibold">{{ $alert->title }}</span>
                                <span class="block text-[10px] text-muted">{{ $alert->ruleLabel() }} · <x-date :value="$alert->created_at" /></span>
                            </td>
                            <td class="align-top">
                                @if ($alert->account_id)
                                    @can('players.view')
                                        <a href="{{ route('admin.players.show', $alert->account_id) }}" class="rt-link font-semibold">{{ $alert->account?->name ?? '#'.$alert->account_id }}</a>
                                    @else
                                        {{ $alert->account?->name ?? '#'.$alert->account_id }}
                                    @endcan
                                    @if (in_array($alert->account_id, $frozen, true))
                                        <x-badge variant="warning" soft icon="snowflake" class="mt-1">Congelada</x-badge>
                                    @elseif ($status === 'open')
                                        @can('players.ban')
                                            <x-button variant="secondary" size="sm" icon="snowflake" class="mt-1"
                                                :href="route('admin.players.show', ['account' => $alert->account_id, 'tab' => 'security']).'#congelar'">Congelar</x-button>
                                        @endcan
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="max-w-sm whitespace-normal align-top text-[11px]">
                                @foreach ($alert->details ?? [] as $label => $value)
                                    <span class="block"><span class="text-muted">{{ $label }}:</span> @if ($label === 'IP')<a href="{{ route('admin.players', ['q' => $value]) }}" class="rt-link" data-tooltip="Ver contas com este IP">{{ $value }}</a>@else{{ $value }}@endif</span>
                                @endforeach
                            </td>
                            <td class="align-top">
                                @if ($alert->status === 'open')
                                    <form method="POST" action="{{ route('admin.fraud.close', $alert) }}" class="flex flex-wrap items-center gap-1.5">
                                        @csrf
                                        <x-input name="note" maxlength="255" required placeholder="O que foi apurado" aria-label="O que foi apurado" class="w-56" />
                                        <x-button variant="success" size="sm" name="status" value="resolved" icon="check">Resolvido</x-button>
                                        <x-button variant="secondary" size="sm" name="status" value="dismissed" icon="x">Falso positivo</x-button>
                                    </form>
                                @else
                                    <span class="text-[11px]">{{ $alert->handler?->name ?? '—' }} · <x-date :value="$alert->handled_at" /></span>
                                    <span class="block max-w-xs whitespace-normal text-[11px] text-muted">“{{ $alert->note }}”</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($alerts->hasPages())
                <x-pagination :paginator="$alerts" label="alertas" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Alerta não é prova: confira o extrato de coins, os pedidos e o histórico de acessos da conta antes de punir. Limites das regras em <code>config/ot.php</code> (fraud).</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
