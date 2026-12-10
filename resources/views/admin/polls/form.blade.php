@extends('layouts.admin')

@section('title', $poll->exists ? 'Editar enquete' : 'Nova enquete')

@php
    $local = fn ($date) => $date?->setTimezone(config('app.timezone'))->format('Y-m-d\TH:i');
    $crumbs = ['Conteúdo' => null, 'Enquetes' => route('admin.polls')] + ($poll->exists ? [$poll->title => route('admin.polls.show', $poll)] : []);
@endphp

@section('header')
    <x-admin.page-header :title="$poll->exists ? 'Editar enquete' : 'Nova enquete'" :crumbs="$crumbs" />
@endsection

@section('content')
    <form method="POST" action="{{ $poll->exists ? route('admin.polls.update', $poll) : route('admin.polls.store') }}" class="space-y-4">
        @csrf
        @if ($poll->exists) @method('PUT') @endif

        <div class="grid grid-cols-1 gap-4 xl:grid-cols-[2fr_1fr]">
            <x-admin.card title="Pergunta" icon="vote">
                <div class="space-y-3">
                    <x-field name="title" label="Título" :value="$poll->title" maxlength="120" mark="required" required />
                    <x-textarea name="description" label="Descrição" :value="$poll->description" rows="3" maxlength="2000" mark="optional"
                        hint="Explique o que está sendo votado." />
                    @if ($optionsLocked)
                        <div>
                            <x-form.label>Opções</x-form.label>
                            <ol class="list-decimal space-y-0.5 pl-5 text-xs">
                                @foreach ($poll->options as $option)<li>{{ $option->text }}</li>@endforeach
                            </ol>
                            <x-alert type="info" class="mt-2">A enquete já tem votos, então as opções não podem mais mudar.</x-alert>
                        </div>
                    @else
                        <x-textarea name="options" label="Opções" :value="$options" rows="6" mark="required" required
                            hint="Uma opção por linha, de 2 a 10, com até 160 caracteres cada." />
                    @endif
                </div>
            </x-admin.card>

            <x-admin.card title="Período e regras" icon="calendar-clock">
                <div class="space-y-3">
                    <x-field name="starts_at" type="datetime-local" label="Início" :value="$local($poll->starts_at)"
                        hint="Vazio = agora. Uma data futura deixa a enquete agendada." />
                    <x-field name="ends_at" type="datetime-local" label="Fim" :value="$local($poll->ends_at)" mark="required" required />
                    <x-field name="min_level" type="number" label="Level mínimo para votar" :value="$poll->min_level" min="0" max="5000"
                        hint="Algum personagem da conta precisa ter esse level. 0 = qualquer conta." />
                </div>
            </x-admin.card>
        </div>

        <div class="rt-admin-savebar">
            <x-button variant="success" icon="save">{{ $poll->exists ? 'Salvar alterações' : 'Criar enquete' }}</x-button>
            <x-button variant="secondary" :href="$poll->exists ? route('admin.polls.show', $poll) : route('admin.polls')">Cancelar</x-button>
        </div>
    </form>
@endsection
