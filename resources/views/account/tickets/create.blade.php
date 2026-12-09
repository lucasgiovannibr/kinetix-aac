@extends('layouts.app')

@section('title', 'Criar Ticket de Suporte')

@php
    $selected = old('category', $category ?? 'bug');
    if (! array_key_exists($selected, \App\Models\Ticket::CATEGORY_INFO)) { $selected = 'bug'; }
@endphp

@section('content')
    <x-panel title="Criar Ticket de Suporte" icon="ticket">
        <x-slot:actions>
            <x-button size="sm" :href="route('support')">Voltar para Tickets</x-button>
        </x-slot:actions>

        <p class="mb-3 text-xs">Por favor, descreva seu problema em detalhes. Nossa equipe de suporte responderá o mais rápido possível.</p>

        <form method="POST" action="{{ route('account.tickets.store') }}" enctype="multipart/form-data" class="space-y-4" data-ticket-form>
            @csrf

            <fieldset>
                <legend class="rt-label">Categoria <span class="text-danger">*</span></legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                    @foreach (\App\Models\Ticket::CATEGORY_INFO as $key => [$label, $desc])
                        <label class="tk-cat">
                            <input type="radio" name="category" value="{{ $key }}" class="sr-only" data-desc="{{ $desc }}" @checked($selected === $key) required>
                            <span class="block text-xs font-semibold">{{ $label }}</span>
                            <span class="mt-0.5 block text-[10px] leading-snug text-muted line-clamp-2">{{ $desc }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 flex items-center gap-1.5 rounded border border-line bg-surface px-2 py-1.5 text-[10px]">
                    <x-icon name="file-warning" class="w-3 h-3 shrink-0" /><span data-cat-desc>{{ \App\Models\Ticket::CATEGORY_INFO[$selected][1] }}</span>
                </p>
                <x-form.error name="category" />
            </fieldset>

            <x-form-select name="character_name" label="Vincular a Personagem" :mark="$characters->isNotEmpty() ? 'required' : null"
                :options="$characters->all()" placeholder="Selecione um personagem..." :required="$characters->isNotEmpty()"
                hint="Vincular um personagem nos ajuda a atendê-lo mais rápido." />

            <x-field name="subject" label="Título" mark="required" minlength="4" maxlength="78" placeholder="Breve descrição do seu problema" required data-count="#subject-count">
                <x-slot:hint><span class="flex justify-between"><span>Mínimo 4 caracteres</span><span id="subject-count">0/78</span></span></x-slot:hint>
            </x-field>

            <x-textarea name="body" label="Mensagem" mark="required" rows="9" minlength="10" maxlength="5000" placeholder="Descreva o que aconteceu, quando (data e hora) e onde no jogo." required
                hint="Mínimo 10 caracteres. Nunca informe sua senha à equipe." />

            <div>
                <x-form.label mark="optional">Anexos</x-form.label>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button as="label" variant="secondary" size="sm" icon="link">
                        Anexar Imagem
                        <input type="file" name="attachments[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple class="sr-only" data-attach>
                    </x-button>
                    <span class="text-[10px] text-muted" data-attach-count>0/3 arquivos</span>
                </div>
                <div class="mt-2 flex flex-wrap gap-2" data-attach-preview></div>
                <p class="mt-1 text-[10px] text-muted">Você pode anexar até 3 imagens (JPEG, PNG, GIF, WebP). Máximo 2MB cada.</p>
                <x-form.error name="attachments" />
                <x-form.error name="attachments.*" />
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-line pt-3">
                <a href="{{ route('support') }}" class="text-xs hover:underline">Cancelar</a>
                <x-button icon="arrow-right">Enviar Ticket</x-button>
            </div>
        </form>
    </x-panel>
@endsection
