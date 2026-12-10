@extends('layouts.admin')

@section('title', 'Busca de itens')

@section('header')
    <x-admin.page-header title="Busca de itens" :crumbs="['Jogadores' => null]"
        description="Quem tem um item e onde ele está: inventário (com as mochilas), depot, caixa de entrada e stash. Use para investigar dupe, item perdido ou item que não devia existir." />
@endsection

@section('content')
    <x-admin.card>
        <x-search-bar :action="route('admin.items')" name="q" :value="$search" placeholder="magic plate armor ou 3366"
            label="Nome ou número do item" button="Buscar" input-class="min-w-0 flex-1" />
        @unless ($catalog)
            <x-alert type="warning" class="mt-3">
                O site não achou o items.xml do servidor (pasta do config.lua). Por enquanto, busque pelo número do item.
            </x-alert>
        @endunless
    </x-admin.card>

    @if ($search !== '' && ! $item)
        <x-admin.card :title="$suggestions ? 'Qual destes itens?' : null" icon="list">
            @if ($suggestions)
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($suggestions as $name)
                        <x-admin.chip :href="route('admin.items', ['q' => $name])">{{ $name }}</x-admin.chip>
                    @endforeach
                </div>
                @if (count($suggestions) === App\Support\ItemSearch::SUGGESTIONS)
                    <p class="mt-2 text-[11px] text-muted">Mostrando os primeiros {{ count($suggestions) }}. Digite mais do nome para afinar.</p>
                @endif
            @else
                <x-admin.empty icon="package-x">Nenhum item com "{{ $search }}" no nome.</x-admin.empty>
            @endif
        </x-admin.card>
    @endif

    @if ($item)
        <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <x-admin.kpi label="Personagens" icon="users" :hint="App\Support\DisplayNumber::format($result['accounts']).' '.($result['accounts'] === 1 ? 'conta' : 'contas')"><x-number :value="$result['characters']" /></x-admin.kpi>
            <x-admin.kpi label="Unidades no jogo" icon="package" hint="Em todos os lugares"><x-number :value="$result['units']" /></x-admin.kpi>
            <x-admin.kpi label="Com jogadores" icon="backpack" hint="Inventário e mochilas"><x-number :value="$result['places']['equipment']" /></x-admin.kpi>
            <x-admin.kpi label="Guardadas" icon="warehouse" :hint="'Depot '.App\Support\DisplayNumber::format($result['places']['depot']).' · Stash '.App\Support\DisplayNumber::format($result['places']['stash'])">
                <x-number :value="$result['places']['depot'] + $result['places']['inbox'] + $result['places']['stash']" />
            </x-admin.kpi>
        </div>

        <x-admin.card :title="$item['name']" icon="package-search" flush>
            <x-slot:toolbar>
                <span class="text-[11px] text-muted">Item {{ implode(', ', array_map(fn ($id) => '#'.$id, array_slice($item['ids'], 0, 6))) }}{{ count($item['ids']) > 6 ? '…' : '' }}</span>
            </x-slot:toolbar>

            @if (! $result['holders'])
                <x-admin.empty icon="package-x">Nenhum personagem tem este item.</x-admin.empty>
            @else
                <x-table scroll class="min-w-max">
                    <thead>
                        <tr>
                            <th>Personagem</th>
                            @foreach ($places as $label)
                                <th class="text-right">{{ $label }}</th>
                            @endforeach
                            <th class="text-right">Total</th>
                            <th><span class="sr-only">Conta</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result['holders'] as $holder)
                            <tr>
                                <td>
                                    <x-character.link :name="$holder['name']" external class="font-semibold" />
                                    <x-character.summary :vocation="$holder['vocation']" :level="$holder['level']" class="block text-[10px] text-muted" />
                                </td>
                                @foreach (array_keys($places) as $place)
                                    <td class="text-right">
                                        @if ($holder['places'][$place] ?? 0)
                                            <x-number :value="$holder['places'][$place]" />
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endforeach
                                <td class="text-right font-semibold"><x-number :value="$holder['total']" /></td>
                                <td class="text-right">
                                    <x-button :href="route('admin.players.show', $holder['account_id'])" size="sm" variant="secondary" icon="user-search">Conta {{ $holder['account_id'] }}</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif

            <x-slot:footer>
                <p class="text-[11px] text-muted">
                    @if ($result['characters'] > count($result['holders']))
                        Mostrando os {{ count($result['holders']) }} personagens com mais unidades, de <x-number :value="$result['characters']" />.
                    @endif
                    Os números são do último save do jogo: o que o personagem fez depois de entrar ainda não aparece. Itens que estão no chão ou em casas não entram. Em itens com cargas, conta o número de cargas.
                </p>
            </x-slot:footer>
        </x-admin.card>
    @endif
@endsection
