@extends('layouts.admin')

@section('title', 'Nomes proibidos')

@section('header')
    <x-admin.page-header title="Nomes proibidos" :crumbs="['Jogadores' => null]"
        description="Termos que não podem aparecer em nomes de personagem e de guilda: no site, no client e nas trocas de nome. Maiúsculas e espaços repetidos não contam. Nomes que já existem não mudam sozinhos." />
@endsection

@section('content')
    <div class="grid grid-cols-1 gap-3 lg:grid-cols-[3fr_2fr]">
        <x-admin.card title="Proibir um termo" icon="shield-ban">
            <form method="POST" action="{{ route('admin.names.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <x-field name="term" label="Termo" mark="required" minlength="2" maxlength="30" required placeholder="Ex.: gm, admin, Rook Sample"
                        hint="Letras sem acento, números e espaços." />
                    <x-field name="reason" label="Motivo" mark="optional" maxlength="120" placeholder="Ex.: Finge ser da equipe" />
                </div>
                <fieldset>
                    <x-form.label mark="required">Como comparar</x-form.label>
                    <div class="grid grid-cols-1 gap-2 2xl:grid-cols-3">
                        @foreach ($matches as $value => [$title, $description, $example])
                            <x-form.choice name="match" :value="$value" :title="$title" :description="$description.' '.$example" :checked="$value === 'word'" />
                        @endforeach
                    </div>
                    <x-form.error name="match" />
                </fieldset>
                <div class="flex justify-end">
                    <x-button size="sm" icon="plus">Proibir</x-button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card title="Testar um nome" icon="flask-conical">
            <form method="GET" action="{{ route('admin.names') }}" class="flex gap-2">
                <x-input name="test" :value="$test" maxlength="30" placeholder="Ex.: Gm Lucas" aria-label="Nome para testar" class="min-w-0 flex-1" />
                <x-button variant="secondary" size="sm" icon="search">Testar</x-button>
            </form>
            @if ($test !== '')
                @if ($testMatch)
                    <x-alert type="error" icon="ban" class="mt-3">
                        "{{ $test }}" é bloqueado por "{{ $testMatch['term'] }}" ({{ $matches[$testMatch['match']][0] ?? $testMatch['match'] }}){{ $testMatch['reason'] ? ': '.$testMatch['reason'] : '' }}.
                    </x-alert>
                @else
                    <x-alert icon="circle-check" class="mt-3">"{{ $test }}" não bate com nenhum termo da lista.</x-alert>
                @endif
            @endif
            <p class="mt-3 text-[11px] text-muted">O teste olha só esta lista. O nome ainda precisa seguir as outras regras (letras, até 3 palavras, não estar em uso).</p>
        </x-admin.card>
    </div>

    @if ($rule)
        <x-admin.card :title="'Já usam nomes com “'.$rule->term.'”'" icon="users" flush>
            <x-slot:actions>
                <x-button variant="secondary" size="sm" icon="x" :href="route('admin.names')">Fechar</x-button>
            </x-slot:actions>
            @if ($existing->isEmpty())
                <x-admin.empty icon="circle-check">Nenhum personagem usa um nome que esta regra bloquearia.</x-admin.empty>
            @else
                <x-table scroll>
                    <thead><tr><th>Personagem</th><th>Level</th><th><span class="sr-only">Ações</span></th></tr></thead>
                    <tbody>
                        @foreach ($existing as $player)
                            <tr>
                                <td><x-character.link :name="$player->name" /></td>
                                <td><x-number :value="$player->level" /></td>
                                <td class="text-right">
                                    <x-button variant="secondary" size="sm" icon="pencil-line"
                                        :href="route('admin.players.show', ['account' => $player->account_id, 'tab' => 'requirements', 'type' => 'rename_character', 'player' => $player->id])">Pedir troca de nome</x-button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table>
            @endif
            <x-slot:footer><p class="text-[11px] text-muted">A regra só vale para nomes novos. Para estes, peça a troca (o jogador escolhe outro nome, com prazo) ou dê namelock pela conta.</p></x-slot:footer>
        </x-admin.card>
    @endif

    <x-admin.card :title="'Lista ('.$total.')'" icon="list" flush>
        <x-slot:toolbar>
            <x-search-bar :action="route('admin.names')" :value="$search" placeholder="Buscar termo" />
        </x-slot:toolbar>
        @if ($rules->isEmpty())
            <x-admin.empty icon="shield-ban">{{ $search !== '' ? 'Nenhum termo encontrado.' : 'Nenhum nome proibido ainda.' }}</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Termo</th><th>Comparar</th><th>Motivo</th><th>Por</th><th><span class="sr-only">Ações</span></th></tr></thead>
                <tbody>
                    @foreach ($rules as $item)
                        <tr>
                            <td class="font-semibold">{{ $item->term }}</td>
                            <td><x-badge variant="neutral" soft>{{ $item->matchLabel() }}</x-badge></td>
                            <td class="max-w-xs whitespace-normal text-muted">{{ $item->reason ?? '—' }}</td>
                            <td class="whitespace-nowrap text-[11px]">{{ $item->author?->name ?? '—' }} · <x-date :value="$item->created_at" format="date" /></td>
                            <td>
                                <span class="flex justify-end gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="users" :href="route('admin.names', ['rule' => $item->id])">Quem já usa</x-button>
                                    <form method="POST" action="{{ route('admin.names.destroy', $item) }}" data-confirm="Tirar &quot;{{ $item->term }}&quot; da lista? Nomes com ele voltam a ser aceitos.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2" aria-label="Retirar" data-tooltip="Retirar da lista" />
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
        @if ($rules->hasPages())
            <x-slot:footer><x-pagination :paginator="$rules" label="Páginas de nomes proibidos" /></x-slot:footer>
        @endif
    </x-admin.card>
@endsection
