@extends('layouts.admin')

@section('title', 'Pendências')

@section('header')
    <x-admin.page-header title="Pendências" :crumbs="['Jogadores' => null]"
        description="O que a equipe pediu e o próprio jogador resolve pelo site. Para criar, abra a ficha da conta, aba Pendências." />
@endsection

@section('content')
    <x-admin.card flush>
        <x-slot:actions>
            <div class="mr-auto flex flex-wrap gap-1.5">
                @foreach ($filters as $key => $label)
                    <x-admin.chip :href="route('admin.requirements', ['filter' => $key])" :active="$filter === $key" :count="$counts[$key] ?? null" :alert="$key === 'overdue'">{{ $label }}</x-admin.chip>
                @endforeach
            </div>
        </x-slot:actions>

        @if ($requirements->isEmpty())
            <x-admin.empty icon="list-checks">Nenhuma pendência nesta situação.</x-admin.empty>
        @else
            <x-table scroll class="min-w-max">
                <thead><tr><th>Conta</th><th>Pendência</th><th>Situação</th><th>Prazo</th><th>Criada por</th><th>Resultado</th></tr></thead>
                <tbody>
                    @foreach ($requirements as $r)
                        <tr>
                            <td><a href="{{ route('admin.players.show', ['account' => $r->account_id, 'tab' => 'requirements']) }}" class="rt-link font-semibold">{{ $r->account?->name ?? '#'.$r->account_id }}</a></td>
                            <td>
                                <span class="inline-flex items-center gap-1"><x-icon :name="$r->typeIcon()" class="h-3 w-3" />{{ $r->typeLabel() }}</span>
                                @if ($r->player_name)<span class="block text-[10px] text-muted">{{ $r->player_name }}</span>@endif
                            </td>
                            <td><x-badge :variant="$r->statusVariant()" soft>{{ $r->statusLabel() }}</x-badge></td>
                            <td class="whitespace-nowrap"><x-date :value="$r->due_at" /></td>
                            <td class="whitespace-nowrap">{{ $r->creator?->name ?? '—' }}<span class="block text-[10px] text-muted"><x-date :value="$r->created_at" format="date" /></span></td>
                            <td class="max-w-xs whitespace-normal text-[11px]">{{ $r->resolution ?? ($r->expired_at && $r->type === 'rename_character' ? 'Personagem bloqueado por nome.' : '—') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        <x-slot:footer>
            @if ($requirements->hasPages())
                <x-pagination :paginator="$requirements" label="pendências" class="mb-2" />
            @endif
            <p class="text-[11px] text-muted">Troca de nome vencida bloqueia o personagem por nome (namelock) até o jogador trocar; cancelar a pendência retira o bloqueio.</p>
        </x-slot:footer>
    </x-admin.card>
@endsection
