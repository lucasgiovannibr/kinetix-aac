@extends('layouts.admin')

@section('title', 'Mensagens prontas')

@section('header')
    <x-admin.page-header title="Mensagens prontas" :crumbs="['Suporte' => null]"
        description="Respostas salvas para usar nos tickets. No ticket, um clique põe o texto na caixa de resposta, e dá para editar antes de enviar." />
@endsection

@section('content')
    <x-admin.card :title="$editing ? 'Editar mensagem' : 'Nova mensagem'" :icon="$editing ? 'pencil' : 'plus'">
        <form method="POST" action="{{ $editing ? route('admin.ticket-replies.update', $editing) : route('admin.ticket-replies.store') }}" class="space-y-3">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-[2fr_1fr]">
                <x-field name="title" label="Nome do botão" mark="required" minlength="2" maxlength="60" required :value="$editing?->title"
                    placeholder="Ex.: Lag: pedir tracert" hint="Só a equipe vê." />
                <x-form-select name="category" label="Categoria" :options="$categories" placeholder="Todas" :selected="$editing?->category"
                    hint="Nos tickets dessa categoria, a mensagem aparece primeiro." />
            </div>
            <x-textarea name="body" id="reply-text" label="Texto" mark="required" rows="8" minlength="5" maxlength="4000" required :value="$editing?->body">
                <x-slot:hint>
                    Marcadores trocados pelos dados do ticket:
                    @foreach ($placeholders as $placeholder => $meaning)
                        <code>{{ $placeholder }}</code> ({{ $meaning }}){{ $loop->last ? '.' : ',' }}
                    @endforeach
                </x-slot:hint>
            </x-textarea>
            <div class="flex justify-end gap-2">
                @if ($editing)
                    <x-button variant="secondary" size="sm" :href="route('admin.ticket-replies')">Cancelar</x-button>
                @endif
                <x-button size="sm" icon="save">{{ $editing ? 'Salvar' : 'Criar mensagem' }}</x-button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card title="Mensagens" icon="message-square-text" flush>
        @if ($replies->isEmpty())
            <x-admin.empty icon="message-square-text">Nenhuma mensagem pronta.</x-admin.empty>
        @else
            <x-table scroll>
                <thead><tr><th>Mensagem</th><th>Categoria</th><th>Usos</th><th>Último uso</th><th>Ações</th></tr></thead>
                <tbody>
                    @foreach ($replies as $reply)
                        <tr>
                            <td class="min-w-60 align-top">
                                <span class="font-semibold">{{ $reply->title }}</span>
                                <span class="block max-w-md whitespace-pre-line text-[11px] text-muted">{{ $reply->body }}</span>
                            </td>
                            <td class="align-top whitespace-nowrap">{{ $reply->categoryLabel() }}</td>
                            <td class="align-top"><x-number :value="$reply->uses" /></td>
                            <td class="align-top whitespace-nowrap"><x-date :value="$reply->last_used_at" empty="Nunca" /></td>
                            <td class="align-top">
                                <div class="flex gap-1.5">
                                    <x-button variant="secondary" size="sm" icon="pencil" :href="route('admin.ticket-replies', ['edit' => $reply->id])">Editar</x-button>
                                    <form method="POST" action="{{ route('admin.ticket-replies.destroy', $reply) }}" data-confirm="Excluir a mensagem &quot;{{ $reply->title }}&quot;? As respostas já enviadas não mudam.">
                                        @csrf @method('DELETE')
                                        <x-button variant="danger" size="sm" icon="trash-2">Excluir</x-button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-table>
        @endif
    </x-admin.card>
@endsection
