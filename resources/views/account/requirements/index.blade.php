@extends('layouts.app')

@section('title', 'Pendências da Conta')

@section('content')
    <x-panel title="Pendências da Conta" icon="list-checks">
        <x-status />
        <x-back-link :href="route('account')" class="mb-3">Voltar para Conta</x-back-link>

        @if ($pending->isEmpty())
            <div class="py-6 text-center text-xs text-muted">
                <x-icon name="circle-check" class="mx-auto mb-2 h-7 w-7 opacity-60" />
                Nenhuma pendência. Está tudo em dia com a sua conta.
            </div>
        @else
            <p class="mb-3 text-xs text-muted">A equipe pediu as ações abaixo. Resolva cada uma até o prazo.</p>
            <div class="space-y-2">
                @foreach ($pending as $requirement)
                    <x-card class="space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-icon :name="$requirement->typeIcon()" class="h-4 w-4" />
                            <span class="text-xs font-semibold">{{ $requirement->typeLabel() }}@if ($requirement->player_name): {{ $requirement->player_name }}@endif</span>
                            <x-badge :variant="$requirement->statusVariant()" soft class="ml-auto">{{ $requirement->statusLabel() }}</x-badge>
                        </div>
                        <p class="whitespace-pre-line text-xs">{{ $requirement->message }}</p>
                        <p class="text-[10px] text-muted">
                            Prazo: {{ $requirement->due_at->format('d/m/Y H:i') }}. {{ $requirement->isOverdue() && $requirement->type === 'rename_character'
                                ? 'O prazo venceu e o personagem está bloqueado até você trocar o nome.'
                                : 'Se o prazo vencer: '.$requirement->consequence() }}
                        </p>
                        <div class="flex flex-wrap gap-2 border-t border-line pt-2">
                            @switch($requirement->type)
                                @case('rename_character')
                                    <x-button size="sm" icon="pencil-line" :href="route('account.requirements.rename', $requirement)">Trocar o nome</x-button>
                                    @break
                                @case('acknowledge_warning')
                                    <form method="POST" action="{{ route('account.requirements.acknowledge', $requirement) }}">
                                        @csrf
                                        <x-button size="sm" variant="success" icon="check">Li e entendi</x-button>
                                    </form>
                                    @break
                                @case('enable_two_factor')
                                    <x-button size="sm" icon="shield-check" :href="route('account.manage').'#2fa'">Ativar agora</x-button>
                                    @break
                            @endswitch
                        </div>
                    </x-card>
                @endforeach
            </div>
        @endif
    </x-panel>

    @if ($history->isNotEmpty())
        <x-panel title="Resolvidas" icon="history">
            <x-table scroll>
                <thead><tr><th>Pendência</th><th>Resultado</th><th>Data</th></tr></thead>
                <tbody>
                    @foreach ($history as $requirement)
                        <tr>
                            <td>{{ $requirement->typeLabel() }}@if ($requirement->player_name) <span class="text-muted">({{ $requirement->player_name }})</span>@endif</td>
                            <td>{{ $requirement->resolution }}</td>
                            <td class="whitespace-nowrap">{{ $requirement->resolved_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        </x-panel>
    @endif
@endsection
