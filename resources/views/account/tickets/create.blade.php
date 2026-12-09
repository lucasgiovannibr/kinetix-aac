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
                <legend class="rt-label">Categoria <span class="text-[var(--color-danger)]">*</span></legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2">
                    @foreach (\App\Models\Ticket::CATEGORY_INFO as $key => [$label, $desc])
                        <label class="tk-cat">
                            <input type="radio" name="category" value="{{ $key }}" class="sr-only" data-desc="{{ $desc }}" @checked($selected === $key) required>
                            <span class="block text-xs font-semibold">{{ $label }}</span>
                            <span class="mt-0.5 block text-[10px] leading-snug text-[var(--text-muted)] line-clamp-2">{{ $desc }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="mt-2 flex items-center gap-1.5 rounded border border-[var(--box-inner-border)] bg-[var(--box-inner-bg)] px-2 py-1.5 text-[10px]">
                    <x-icon name="file-warning" class="w-3 h-3 shrink-0" /><span data-cat-desc>{{ \App\Models\Ticket::CATEGORY_INFO[$selected][1] }}</span>
                </p>
                @error('category')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            </fieldset>

            <div>
                <label for="character_name" class="rt-label">Vincular a Personagem @if ($characters->isNotEmpty())<span class="text-[var(--color-danger)]">*</span>@endif</label>
                <select id="character_name" name="character_name" class="rt-input" @required($characters->isNotEmpty())>
                    <option value="">Selecione um personagem...</option>
                    @foreach ($characters as $name)<option value="{{ $name }}" @selected(old('character_name') === $name)>{{ $name }}</option>@endforeach
                </select>
                <p class="mt-1 text-[10px] text-[var(--text-muted)]">Vincular um personagem nos ajuda a atendê-lo mais rápido.</p>
                @error('character_name')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="subject" class="rt-label">Título <span class="text-[var(--color-danger)]">*</span></label>
                <input id="subject" name="subject" value="{{ old('subject') }}" minlength="4" maxlength="78" class="rt-input" placeholder="Breve descrição do seu problema" required data-count="#subject-count">
                <div class="mt-1 flex justify-between text-[10px] text-[var(--text-muted)]"><span>Mínimo 4 caracteres</span><span id="subject-count">0/78</span></div>
                @error('subject')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="body" class="rt-label">Mensagem <span class="text-[var(--color-danger)]">*</span></label>
                <textarea id="body" name="body" rows="9" minlength="10" maxlength="5000" class="rt-input resize-y" placeholder="Descreva o que aconteceu, quando (data e hora) e onde no jogo." required>{{ old('body') }}</textarea>
                <p class="mt-1 text-[10px] text-[var(--text-muted)]">Mínimo 10 caracteres. Nunca informe sua senha à equipe.</p>
                @error('body')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            </div>

            <div>
                <p class="rt-label">Anexos <span class="font-normal text-[var(--text-muted)]">(opcional)</span></p>
                <div class="flex flex-wrap items-center gap-2">
                    <x-button as="label" variant="secondary" size="sm" icon="link">
                        Anexar Imagem
                        <input type="file" name="attachments[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple class="sr-only" data-attach>
                    </x-button>
                    <span class="text-[10px] text-[var(--text-muted)]" data-attach-count>0/3 arquivos</span>
                </div>
                <div class="mt-2 flex flex-wrap gap-2" data-attach-preview></div>
                <p class="mt-1 text-[10px] text-[var(--text-muted)]">Você pode anexar até 3 imagens (JPEG, PNG, GIF, WebP). Máximo 2MB cada.</p>
                @error('attachments')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
                @error('attachments.*')<p class="mt-1 text-[11px] font-medium text-[var(--color-danger)]">{{ $message }}</p>@enderror
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-[var(--box-inner-border)] pt-3">
                <a href="{{ route('support') }}" class="text-xs hover:underline">Cancelar</a>
                <x-button icon="arrow-right">Enviar Ticket</x-button>
            </div>
        </form>
    </x-panel>
@endsection
