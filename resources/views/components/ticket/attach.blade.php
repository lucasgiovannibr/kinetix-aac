@props(['max' => \App\Models\Ticket::MAX_FILES])
{{--
    Escolha de imagens para anexar a uma mensagem de ticket (botão, contador, miniaturas e erros).
    O formulário precisa de enctype="multipart/form-data". O JS (data-attach-box) corta em $max imagens de até 2MB.

    Props:
    max: número máximo de imagens (padrão Ticket::MAX_FILES)

    <x-ticket.attach />
--}}
<div {{ $attributes }} data-attach-box data-attach-max="{{ $max }}">
    <x-form.label mark="optional">Anexos</x-form.label>
    <div class="flex flex-wrap items-center gap-2">
        <x-button as="label" variant="secondary" size="sm" icon="image-plus">
            Anexar Imagem
            <input type="file" name="attachments[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple class="sr-only" data-attach>
        </x-button>
        <span class="text-[10px] text-muted" data-attach-count>0/{{ $max }} arquivos</span>
    </div>
    <div class="mt-2 flex flex-wrap gap-2" data-attach-preview></div>
    <p class="mt-1 text-[10px] text-muted">Até {{ $max }} imagens (JPEG, PNG, GIF, WebP). Máximo 2MB cada.</p>
    <x-form.error name="attachments" />
    <x-form.error name="attachments.*" />
</div>
