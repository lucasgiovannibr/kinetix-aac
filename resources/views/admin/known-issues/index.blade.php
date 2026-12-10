@extends('layouts.admin')

@section('title', 'Problemas conhecidos')

@section('header')
    <x-admin.page-header title="Problemas conhecidos" :crumbs="['Suporte' => null]"
        description="Avisos que o jogador vê no suporte antes de abrir ticket. Ligue os tickets sobre o mesmo problema a ele: ao resolver, todos recebem a resposta." />
@endsection

@section('content')
    <x-admin.card :title="$editing ? 'Editar problema' : 'Publicar problema'" :icon="$editing ? 'pencil' : 'plus'">
        <form method="POST" action="{{ $editing ? route('admin.known-issues.update', $editing) : route('admin.known-issues.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr]">
                <x-field name="title" label="Título" mark="required" minlength="4" maxlength="120" required :value="$editing?->title"
                    placeholder="Ex.: Coins do PIX demorando para entrar" />
                <x-form-select name="category" label="Categoria" :options="$categories" placeholder="Todas (aparece sempre)" :selected="$editing?->category"
                    hint="Com categoria, o aviso aparece quando o jogador escolhe ela." />
            </div>
            <x-textarea name="body" label="O que o jogador precisa saber" mark="required" rows="3" minlength="10" maxlength="2000" required
                placeholder="O que acontece, quem é afetado e se precisa fazer algo." :value="$editing?->body" />
            <div class="flex justify-end gap-2">
                @if ($editing)
                    <x-button variant="secondary" size="sm" :href="route('admin.known-issues')">Cancelar</x-button>
                @endif
                <x-button size="sm" :icon="$editing ? 'save' : 'megaphone'">{{ $editing ? 'Salvar' : 'Publicar' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Em aberto" icon="triangle-alert" flush>
        @if ($open->isEmpty())
            <x-admin.empty icon="circle-check">Nenhum problema conhecido em aberto.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Problema</th><th>Categoria</th><th>Tickets</th><th>Resolver</th></tr></thead>
                <tbody>
                    @foreach ($open as $issue)
                        <tr>
                            <td class="align-top">
                                <span class="font-semibold">{{ $issue->title }}</span>
                                <span class="block max-w-md whitespace-pre-line text-[11px] text-muted">{{ $issue->body }}</span>
                                <span class="mt-1.5 flex gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.known-issues', ['edit' => $issue->id])">Editar</x-button>
                                    <form method="POST" action="{{ route('admin.known-issues.destroy', $issue) }}" data-confirm="Excluir este problema? Os tickets ligados ficam sem ele.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2">Excluir</x-button>
                                    </form>
                                </span>
                            </td>
                            <td class="align-top whitespace-nowrap">{{ $issue->categoryLabel() }}</td>
                            <td class="align-top">{{ $issue->tickets_count }} em andamento</td>
                            <td class="align-top">
                                <form method="POST" action="{{ route('admin.known-issues.resolve', $issue) }}" class="flex flex-wrap items-center gap-1.5"
                                    data-confirm="Marcar como resolvido e responder {{ $issue->tickets_count }} ticket(s)?">
                                    @csrf
                                    <x-input name="message" maxlength="2000" placeholder="Mensagem extra (opcional)" aria-label="Mensagem extra" class="w-60" />
                                    <x-button variant="success" size="sm" icon="check">Resolvido</x-button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>

    @if ($resolved->isNotEmpty())
        <x-admin.card title="Resolvidos" icon="circle-check" flush>
            <x-table scroll>
                <thead><tr><th>Problema</th><th>Categoria</th><th>Tickets</th><th>Resolvido em</th></tr></thead>
                <tbody>
                    @foreach ($resolved as $issue)
                        <tr>
                            <td>{{ $issue->title }}</td>
                            <td>{{ $issue->categoryLabel() }}</td>
                            <td>{{ $issue->tickets_count }}</td>
                            <td class="whitespace-nowrap">{{ $issue->resolved_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
            <x-slot:footer><p class="text-[11px] text-muted">Problemas resolvidos ainda aparecem no suporte por {{ \App\Models\KnownIssue::SHOW_RESOLVED_DAYS }} dias, com o selo "Resolvido".</p></x-slot:footer>
        </x-admin.card>
    @endif
@endsection
