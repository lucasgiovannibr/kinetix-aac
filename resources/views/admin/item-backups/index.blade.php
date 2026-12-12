@extends('layouts.admin')

@section('title', 'Itens de '.$character->name)

@section('header')
    <x-admin.page-header title="Itens de {{ $character->name }}"
        :crumbs="['Jogadores' => null, 'Conta '.$accountModel->id => route('admin.players.show', ['account' => $accountModel->id, 'tab' => 'characters'])]"
        description="Cópias dos itens e devoluções feitas pela equipe." />
@endsection

@section('content')
    <x-alert error="items" />
    @if ($canRestore && $blocked)
        <x-alert type="warning" icon="lock" title="Não dá para devolver itens agora">{{ $blocked }}</x-alert>
    @endif

    <x-admin.card title="Cópias" icon="archive" flush>
        @if ($canRestore)
            <x-slot:actions>
                <form method="POST" action="{{ route('admin.players.items.copy', [$accountModel->id, $character->id]) }}">
                    @csrf
                    <x-button variant="secondary" size="sm" icon="copy-plus">Copiar agora</x-button>
                </form>
            </x-slot:actions>
        @endif

        @if ($copies->isEmpty())
            <x-admin.empty icon="archive">Nenhuma cópia ainda. A primeira é feita na próxima hora cheia.</x-admin.empty>
        @else
            <x-table>
                <thead><tr><th>Data</th><th class="text-right">Itens</th><th>Tipo</th><th><span class="sr-only">Comparar</span></th></tr></thead>
                <tbody>
                    @foreach ($copies as $copy)
                        <tr>
                            <td><x-date :value="$copy->taken_at" /></td>
                            <td class="text-right"><x-number :value="$copy->items" /></td>
                            <td>{{ $copy->reasonLabel() }}</td>
                            <td class="text-right">
                                <x-button :href="route('admin.players.items.show', [$accountModel->id, $character->id, $copy->id])" size="sm" variant="secondary" icon="git-compare">Comparar</x-button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif

        <x-slot:footer>
            <x-pagination :paginator="$copies" label="cópias" />
            <p class="text-[11px] text-muted">
                @if ($days > 0)
                    De hora em hora, o site copia os itens de quem jogou. Só guarda uma cópia nova quando algo mudou, e apaga as que passam de {{ $days }} dias (a última fica sempre).
                @else
                    As cópias automáticas estão desligadas (OT_ITEM_BACKUP_DAYS=0).
                @endif
            </p>
        </x-slot:footer>
    </x-admin.card>

    <x-admin.card title="Devoluções" icon="package-check" flush>
        @if ($restores->isEmpty())
            <x-admin.empty icon="package">Nenhum item devolvido a este personagem.</x-admin.empty>
        @else
            <x-timeline>
                @foreach ($restores as $restore)
                    <x-timeline.item :title="$restore->itemsText()" icon="package" :variant="$statuses[$restore->status][1]" :date="$restore->created_at" :by="$restore->author?->name">
                        <div class="space-y-1 whitespace-normal">
                            <p><x-badge :variant="$statuses[$restore->status][1]" soft>{{ $statuses[$restore->status][0] }}</x-badge> <span class="text-[11px] text-muted">{{ $statuses[$restore->status][2] }}</span></p>
                            <p>{{ $restore->reason }}</p>
                            <p class="text-[11px] text-muted">Da cópia de <x-date :value="$restore->snapshot_taken_at" /></p>
                            @if ($canRestore && $restore->status === 'waiting' && ! $blocked && $restore->account_id === $accountModel->id)
                                <form method="POST" action="{{ route('admin.players.items.undo', [$accountModel->id, $character->id, $restore->id]) }}"
                                    data-confirm="Tirar estes itens da caixa de entrada de {{ $character->name }}?" data-confirm-button="Desfazer">
                                    @csrf
                                    <x-button variant="secondary" size="sm" icon="undo-2">Desfazer</x-button>
                                </form>
                            @endif
                        </div>
                    </x-timeline.item>
                @endforeach
            </x-timeline>
        @endif
    </x-admin.card>
@endsection
