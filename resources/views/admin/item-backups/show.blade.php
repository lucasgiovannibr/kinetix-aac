@extends('layouts.admin')

@section('title', 'Comparar itens de '.$character->name)

@section('header')
    <x-admin.page-header title="Cópia de {{ $copy->taken_at->format('d/m/Y H:i') }}"
        :crumbs="['Jogadores' => null, 'Conta '.$accountModel->id => route('admin.players.show', ['account' => $accountModel->id, 'tab' => 'characters']), 'Itens de '.$character->name => route('admin.players.items', [$accountModel->id, $character->id])]"
        description="O que {{ $character->name }} tinha nesta cópia e não tem mais." />
@endsection

@section('content')
    <x-alert error="items" />
    <x-alert error="amounts.*" />

    @if (! $missing)
        <x-admin.card><x-admin.empty icon="package-check">Nada falta: tudo o que estava na cópia continua com o personagem.</x-admin.empty></x-admin.card>
    @else
        <x-alert type="warning" icon="copy" title="Confira antes de devolver">
            A lista mostra o que saiu, não o motivo. O personagem pode ter vendido, trocado, usado ou guardado o item em casa.
            Se o item estiver com outro jogador, devolver cria uma segunda cópia. Veja quem tem o item em "Quem tem".
        </x-alert>
        @if ($canRestore && $blocked)
            <x-alert type="warning" icon="lock" title="Não dá para devolver itens agora">{{ $blocked }}</x-alert>
        @endif

        <form method="POST" action="{{ route('admin.players.items.restore', [$accountModel->id, $character->id, $copy->id]) }}" class="space-y-3"
            data-confirm="Colocar os itens marcados na caixa de entrada de {{ $character->name }}? Dá para desfazer até o jogador entrar." data-confirm-button="Devolver">
            @csrf
            <x-admin.card title="O que falta" icon="package-x" flush>
                <x-table scroll>
                    <thead><tr><th>Item</th><th class="text-right">Falta</th>@if ($canRestore)<th>Devolver</th>@endif<th><span class="sr-only">Quem tem</span></th></tr></thead>
                    <tbody>
                        @foreach ($missing as $item)
                            <tr>
                                <td>
                                    @if ($canRestore && ! $blocked && $item['available'])
                                        <x-checkbox name="items[{{ $item['key'] }}]" :checked="(bool) old('items.'.$item['key'])">{{ $item['name'] }}</x-checkbox>
                                    @else
                                        {{ $item['name'] }}
                                    @endif
                                    <span class="block text-[11px] text-muted">Estava em: {{ $item['place'] }}</span>
                                    @if ($places = $elsewhere[$item['id']] ?? [])
                                        <x-badge variant="warning" soft icon="triangle-alert">Também: {{ implode(', ', $places) }}</x-badge>
                                    @endif
                                </td>
                                <td class="text-right"><x-number :value="$item['missing']" /></td>
                                @if ($canRestore)
                                    <td>
                                        @if (! $item['available'])
                                            <span class="text-muted">Já devolvido</span>
                                        @elseif ($item['stack'] && ! $blocked)
                                            <x-input type="number" name="amounts[{{ $item['key'] }}]" :value="old('amounts.'.$item['key'], $item['available'])" min="1" :max="$item['available']" class="w-24" aria-label="Quantidade de {{ $item['name'] }}" />
                                        @else
                                            <x-number :value="$item['available']" />
                                        @endif
                                    </td>
                                @endif
                                <td class="text-right"><x-button :href="route('admin.items', ['q' => $item['id']])" size="sm" variant="secondary" icon="search">Quem tem</x-button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
                <x-slot:footer>
                    <p class="text-[11px] text-muted">
                        A comparação usa o último save do jogo. Encantos, tier e cargas voltam como estavam na cópia. Mochilas voltam vazias: o que estava dentro aparece em linhas separadas. Itens da Store não entram.
                    </p>
                </x-slot:footer>
            </x-admin.card>

            @if ($canRestore && ! $blocked)
                <x-admin.card title="Devolver itens" icon="package-plus">
                    <div class="space-y-2">
                        <x-field name="reason" label="Motivo" mark="required" required minlength="5" maxlength="255" placeholder="Ex.: Ticket #123, conta invadida" hint="Fica no log de auditoria." />
                        <p class="text-xs text-muted">Os itens marcados são somados na caixa de entrada. Nada do que o personagem tem hoje muda, e o site copia o estado atual antes.</p>
                        <div class="flex justify-end"><x-button icon="package-plus">Devolver itens</x-button></div>
                    </div>
                </x-admin.card>
            @endif
        </form>
    @endif
@endsection
